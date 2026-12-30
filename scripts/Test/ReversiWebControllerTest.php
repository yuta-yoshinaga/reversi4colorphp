<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Controller/ReversiWebController.php';
require_once __DIR__ . '/../Controller/GameCookie.php';

final class ReversiWebControllerTest extends TestCase
{
	private const FOUR = array('mMode' => '1', 'mType' => '1', 'mPlayer' => '1', 'mAssist' => '0', 'mGameSpd' => '1', 'mEndAnim' => '1', 'mMasuCnt' => '8');

	/// 不正な要求を保存せず拒否することを確認する。
	public function testBadRequests(): void
	{
		$text = array('Content-Type' => 'text/plain; charset=UTF-8');
		foreach (array('no func' => array('a' => 'b'), 'a list' => array('func' => array('reset')), 'unknown' => array('func' => '<script>x</script>'), 'another case' => array('func' => 'Reset'), 'empty' => array('func' => '')) as $name => $post) {
			$session = new TestGameServerSession();
			$reply = (new ReversiWebController($session))->handle($post);
			self::assertSame(array(400, $text, false, 0), array($reply['status'], $reply['headers'], strpos($reply['body'], 'script'), $session->saves), "func $name is refused as plain text");
		}
		$bad = array(array('func' => 'setSetting'), array('func' => 'resume'));
		foreach (array(NULL, array('1'), '', '-1', '100', "1\n", ' 1', '1a', '1.0') as $value) {
			$bad[] = array('func' => 'reversiPlay', 'y' => $value, 'x' => '3');
			$bad[] = array('func' => 'reversiPlay', 'y' => '1', 'x' => $value);
		}
		foreach ($bad as $post) {
			$session = $this->started();
			$before = serialize($session->play);
			$reply = (new ReversiWebController($session))->handle($post);
			self::assertSame(array(200, array('Content-Type' => 'application/json'), 'パラメータが不正です。', 1, true), array($reply['status'], $reply['headers'], json_decode($reply['body'], true), $session->saves, serialize($session->play) === $before), 'refuses ' . json_encode($post));
		}
	}

	/// 対局がない場合の 409 応答を確認する。
	public function testLostGame(): void
	{
		foreach (array(array('func' => 'reset'), array('func' => 'redraw'), array('func' => 'undo'), array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'), array('func' => 'reversiPlay', 'y' => '99', 'x' => '99')) as $post) {
			$session = new TestGameServerSession();
			$reply = (new ReversiWebController($session))->handle($post);
			self::assertSame(array(409, array('Content-Type' => 'application/json'), '{"auth":"","callbacks":{}}', 0, NULL), array($reply['status'], $reply['headers'], $reply['body'], $session->saves, $session->play), 'no game: ' . json_encode($post));
		}
		foreach (array('setSetting', 'resume') as $func) {
			$session = new TestGameServerSession();
			$events = $this->send($session, array('func' => $func, 'para' => self::FOUR));
			self::assertSame(array(64, 16, 1, 0), array_merge($this->drawn($events), array($session->saves, $session->play->getmReversi()->getHistoryCnt())), "$func starts a game");
		}
	}

	/// 着手、待った、再描画、リセットを確認する。
	public function testCommands(): void
	{
		$session = $this->started();
		$start = $this->send($session, array('func' => 'redraw'));
		$first = $this->send($session, array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		self::assertSame(array(2, 2), $this->drawn($first), 'a move draws the stone and the turned one');
		self::assertSame(array(array(array(1, 3)), array(array('1d2', '1'))), array($this->params($first, 'LastMove', 2), $this->params($first, 'Moves', 2)), 'a move names the last move and the moves');
		$this->send($session, array('func' => 'reversiPlay', 'y' => '1', 'x' => '1'));
		$undo = $this->send($session, array('func' => 'undo'));
		self::assertSame(array(array(array('1d2', '1')), 64, 17), array_merge(array($this->params($undo, 'Moves', 2)), $this->drawn($undo)), 'undo goes back one move');
		self::assertSame($undo, $this->send($session, array('func' => 'redraw')), 'redraw repeats the drawing');
		$undo = $this->send($session, array('func' => 'undo'));
		self::assertSame($start, $undo, 'undo goes back to the start');
		self::assertSame(array(array('', '')), $this->params($undo, 'Moves', 2), 'nothing is left to take back');
		$this->send($session, array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$reset = $this->send($session, array('func' => 'reset'));
		self::assertSame($start, $reset, 'reset goes back to the start with the same settings');
		self::assertSame(9, $session->saves, 'every command is stored');
		$wrong = $this->send($session, array('func' => 'reversiPlay', 'y' => '99', 'x' => '0'));
		self::assertSame(array(array('エラー', 'そのマスには置けません。')), $this->params($wrong, 'ViewMsgDlg', 2), 'an illegal square is a message');
		$big = $this->send($session, array('func' => 'setSetting', 'para' => array('mMasuCnt' => '1000')));
		self::assertSame(array(144, 16), $this->drawn($big), 'an impossible size gives the usual board');
	}

	/// resume の継続条件と再開を確認する。
	public function testResuming(): void
	{
		$session = $this->started();
		$this->send($session, array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$redraw = $this->send($session, array('func' => 'redraw'));
		self::assertSame($redraw, $this->send($session, array('func' => 'resume', 'para' => self::FOUR)), 'resume with the same settings draws the game');
		$events = $this->send($session, array('func' => 'resume', 'para' => array_merge(self::FOUR, array('mAssist' => '1', 'mGameSpd' => '2', 'mEndAnim' => '0'))));
		$setting = $session->play->getmSetting();
		self::assertSame(array(1, 1, 2, 0), array($session->play->getmReversi()->getHistoryCnt(), $setting->getmAssist(), $setting->getmGameSpd(), $setting->getmEndAnim()), 'resume with other hints, speed and animation goes on');
		self::assertSame(true, count(array_filter($this->params($events, 'DrawSingle', 5), function($event){ return $event[3] > 0; })) > 0, 'and shows the hints');
		foreach (array('mMode' => '0', 'mType' => '0', 'mPlayer' => '4', 'mMasuCnt' => '10') as $key => $value) {
			$session = $this->started();
			$this->send($session, array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
			$this->send($session, array('func' => 'resume', 'para' => array_merge(self::FOUR, array($key => $value))));
			self::assertSame(array(0, (int)$value), array($session->play->getmReversi()->getHistoryCnt(), $session->play->getmSetting()->{"get" . $key}()), "resume with another $key starts a new game");
		}
		$session = $this->started();
		$session->play->setmGameEndSts(1);
		$this->send($session, array('func' => 'resume', 'para' => self::FOUR));
		self::assertSame(0, $session->play->getmGameEndSts(), 'resume after the end starts a new game');
	}

	/// 応答イベントの形と終局通知を確認する。
	public function testEventShapes(): void
	{
		$presenter = new ReversiJsonPresenter();
		self::assertSame(array('auth' => '[SUCCESS]', 'callbacks' => array()), $presenter->result(), 'a reply without events');
		$presenter->viewMsgDlg('a', 'b');
		$presenter->drawSingle(1, 2, 3, 4, 5);
		$presenter->curColMsg('c');
		$presenter->curStsMsg('s');
		$presenter->wait(6);
		$presenter->lastMove(7, 8);
		$presenter->gameResult(4, 3, 1);
		$presenter->moves('1d2', true);
		$presenter->moves('', false);
		self::assertSame(array(
			array('func' => 'ViewMsgDlg', 'param1' => 'a', 'param2' => 'b'),
			array('func' => 'DrawSingle', 'param1' => 1, 'param2' => 2, 'param3' => 3, 'param4' => 4, 'param5' => 5),
			array('func' => 'CurColMsg', 'param1' => 'c'),
			array('func' => 'CurStsMsg', 'param1' => 's'),
			array('func' => 'Wait', 'param1' => 6),
			array('func' => 'LastMove', 'param1' => 7, 'param2' => 8),
			array('func' => 'GameResult', 'param1' => 4, 'param2' => 3, 'param3' => 1),
			array('func' => 'Moves', 'param1' => '1d2', 'param2' => '1'),
			array('func' => 'Moves', 'param1' => '', 'param2' => ''),
		), $presenter->result()['callbacks']['funcs'], 'the name and the parameters of every event');

		// 終局まで進めると、結果が 1 回だけ届く。
		srand(9);
		$session = new TestGameServerSession();
		$this->send($session, array('func' => 'setSetting', 'para' => array('mMode' => '0', 'mType' => '1', 'mPlayer' => '4', 'mMasuCnt' => '6', 'mEndAnim' => '0')));
		$results = array();
		for ($i = 0; $i < 36 && $session->play->getmGameEndSts() == 0; $i++) {
			$point = $session->play->getmReversi()->getPoint(4, 0);
			$events = $this->send($session, array('func' => 'reversiPlay', 'y' => (string)$point->gety(), 'x' => (string)$point->getx()));
			$results = array_merge($results, $this->params($events, 'GameResult', 3));
		}
		self::assertSame(array(1, 4, 1), array(count($results), $results[0][1] ?? NULL, $results[0][2] ?? NULL), 'the result reaches the page once');
	}

	private function started()
	{
		$session = new TestGameServerSession();
		$this->send($session, array('func' => 'setSetting', 'para' => self::FOUR));
		return $session;
	}

	private function send($session, $post)
	{
		$reply = (new ReversiWebController($session))->handle($post);
		$data = json_decode($reply['body'], true);
		if ($reply['status'] !== 200 || !is_array($data) || $data['auth'] !== '[SUCCESS]') return array(array('func' => 'BadReply'));
		return $data['callbacks']['funcs'];
	}

	private function params($events, $name, $count)
	{
		$found = array();
		foreach ($events as $event) {
			if ($event['func'] !== $name) continue;
			$params = array();
			for ($i = 1; $i <= $count; $i++) $params[] = $event["param$i"];
			$found[] = $params;
		}
		return $found;
	}

	private function drawn($events)
	{
		$squares = array();
		foreach ($this->params($events, 'DrawSingle', 3) as $event) $squares[$event[0] . ',' . $event[1]] = $event[2];
		return array(count($squares), count(array_filter($squares)));
	}

	private function newGame($data)
	{
		$play = new ReversiPlay();
		$play->setmSetting(ReversiSetting::fromRequest($data));
		$play->reset();
		return $play;
	}

	private function state($play)
	{
		if (!($play instanceof ReversiPlay)) return NULL;
		$board = $play->getmReversi();
		$setting = $play->getmSetting();
		$size = $setting->getmMasuCnt();
		$state = array($play->getmCurColor(), $play->getmUndone(), $play->getmPlayLock(), $play->getmGameEndSts(), $setting->getmMode(), $setting->getmType(), $setting->getmPlayer(),
			$setting->getmAssist(), $setting->getmGameSpd(), $setting->getmEndAnim(), $size, $setting->getmPlayDrawInterVal(), $setting->getmPlayCpuInterVal(), $setting->getmEndDrawInterVal());
		for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++) {
			$state[] = $board->getMasuSts($y, $x);
			foreach (array(1, 2, 3, 4) as $color) $state[] = $board->getMasuStsCnt($color, $y, $x);
		}
		for ($i = 0; $i < $board->getHistoryCnt(); $i++) {
			$move = $board->getHistory($i);
			$state[] = $move->getColor() . ':' . $move->getPoint()->gety() . ',' . $move->getPoint()->getx();
		}
		return $state;
	}
}

final class TestGameServerSession
{
	public $play = NULL;
	public $saves = 0;
	public function load() { return $this->play; }
	public function save($play) { $this->play = $play; $this->saves++; }
}
