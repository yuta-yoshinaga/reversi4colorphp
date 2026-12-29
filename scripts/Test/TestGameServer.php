<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestGameServer.php
///	@brief			リクエストの処理と対局の Cookie のテストドライバー
///	@author			Yuta Yoshinaga
///	@date			2026.12.30
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Controller/ReversiWebController.php");
require_once("../Controller/GameCookie.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		TestGameServer
///	@brief		リクエストの処理と対局の Cookie のテストドライバー
///
////////////////////////////////////////////////////////////////////////////////
class TestGameServer
{
	private $_allCnt = 0;
	private $_curCnt = 0;

	/// 四人対戦、8x8、アシストなし
	private const FOUR = array('mMode' => '1', 'mType' => '1', 'mPlayer' => '1', 'mAssist' => '0', 'mGameSpd' => '1', 'mEndAnim' => '1', 'mMasuCnt' => '8');

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			テスト実行
	///	@fn				test_run()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	public function test_run()
	{
		$this->_allCnt = 0;
		$this->_curCnt = 0;
		echo "[TestGameServer] Start\n";
		$this->badRequests();
		$this->lostGame();
		$this->commands();
		$this->resuming();
		$this->eventShapes();
		$this->cookies();
		$this->badCookies();
		echo "[TestGameServer] End $this->_curCnt / $this->_allCnt " . ($this->_curCnt === $this->_allCnt ? "SUCCESS" : "FAILUR") . "\n\n";
	}

	/// 受け付けないリクエスト。どれも対局を保存しない。
	private function badRequests()
	{
		$text = array('Content-Type' => 'text/plain; charset=UTF-8');
		foreach (array('no func' => array('a' => 'b'), 'a list' => array('func' => array('reset')), 'unknown' => array('func' => '<script>x</script>'), 'another case' => array('func' => 'Reset'), 'empty' => array('func' => '')) as $name => $post) {
			$session = new TestGameServerSession();
			$reply = (new ReversiWebController($session))->handle($post);
			$this->check("func $name is refused as plain text", array(400, $text, false, 0), array($reply['status'], $reply['headers'], strpos($reply['body'], 'script'), $session->saves));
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
			$this->check('refuses ' . json_encode($post), array(200, array('Content-Type' => 'application/json'), 'パラメータが不正です。', 1, true), array($reply['status'], $reply['headers'], json_decode($reply['body'], true), $session->saves, serialize($session->play) === $before));
		}
	}

	/// 対局が無いとき
	private function lostGame()
	{
		foreach (array(array('func' => 'reset'), array('func' => 'redraw'), array('func' => 'undo'), array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'), array('func' => 'reversiPlay', 'y' => '99', 'x' => '99')) as $post) {
			$session = new TestGameServerSession();
			$reply = (new ReversiWebController($session))->handle($post);
			$this->check('no game: ' . json_encode($post), array(409, array('Content-Type' => 'application/json'), '{"auth":"","callbacks":{}}', 0, NULL), array($reply['status'], $reply['headers'], $reply['body'], $session->saves, $session->play));
		}
		foreach (array('setSetting', 'resume') as $func) {
			$session = new TestGameServerSession();
			$events = $this->send($session, array('func' => $func, 'para' => self::FOUR));
			$this->check("$func starts a game", array(64, 16, 1, 0), array_merge($this->drawn($events), array($session->saves, $session->play->getmReversi()->getHistoryCnt())));
		}
	}

	/// 着手、待った、描き直し、リセット
	private function commands()
	{
		$session = $this->started();
		$start = $this->send($session, array('func' => 'redraw'));
		$first = $this->send($session, array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$this->check('a move draws the stone and the turned one', array(2, 2), $this->drawn($first));
		$this->check('a move names the last move and the moves', array(array(array(1, 3)), array(array('1d2', '1'))), array($this->params($first, 'LastMove', 2), $this->params($first, 'Moves', 2)));
		$this->send($session, array('func' => 'reversiPlay', 'y' => '1', 'x' => '1'));
		$undo = $this->send($session, array('func' => 'undo'));
		$this->check('undo goes back one move', array(array(array('1d2', '1')), 64, 17), array_merge(array($this->params($undo, 'Moves', 2)), $this->drawn($undo)));
		$this->check('redraw repeats the drawing', $undo, $this->send($session, array('func' => 'redraw')));
		$undo = $this->send($session, array('func' => 'undo'));
		$this->check('undo goes back to the start', $start, $undo);
		$this->check('nothing is left to take back', array(array('', '')), $this->params($undo, 'Moves', 2));
		$this->send($session, array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$reset = $this->send($session, array('func' => 'reset'));
		$this->check('reset goes back to the start with the same settings', $start, $reset);
		$this->check('every command is stored', 9, $session->saves);
		$wrong = $this->send($session, array('func' => 'reversiPlay', 'y' => '99', 'x' => '0'));
		$this->check('an illegal square is a message', array(array('エラー', 'そのマスには置けません。')), $this->params($wrong, 'ViewMsgDlg', 2));
		$big = $this->send($session, array('func' => 'setSetting', 'para' => array('mMasuCnt' => '1000')));
		$this->check('an impossible size gives the usual board', array(144, 16), $this->drawn($big));
	}

	/// 続きから
	private function resuming()
	{
		$session = $this->started();
		$this->send($session, array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$redraw = $this->send($session, array('func' => 'redraw'));
		$this->check('resume with the same settings draws the game', $redraw, $this->send($session, array('func' => 'resume', 'para' => self::FOUR)));
		$events = $this->send($session, array('func' => 'resume', 'para' => array_merge(self::FOUR, array('mAssist' => '1', 'mGameSpd' => '2', 'mEndAnim' => '0'))));
		$setting = $session->play->getmSetting();
		$this->check('resume with other hints, speed and animation goes on', array(1, 1, 2, 0), array($session->play->getmReversi()->getHistoryCnt(), $setting->getmAssist(), $setting->getmGameSpd(), $setting->getmEndAnim()));
		$this->check('and shows the hints', true, count(array_filter($this->params($events, 'DrawSingle', 5), function($event){ return $event[3] > 0; })) > 0);
		foreach (array('mMode' => '0', 'mType' => '0', 'mPlayer' => '4', 'mMasuCnt' => '10') as $key => $value) {
			$session = $this->started();
			$this->send($session, array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
			$this->send($session, array('func' => 'resume', 'para' => array_merge(self::FOUR, array($key => $value))));
			$this->check("resume with another $key starts a new game", array(0, (int)$value), array($session->play->getmReversi()->getHistoryCnt(), $session->play->getmSetting()->{"get" . $key}()));
		}
		$session = $this->started();
		$session->play->setmGameEndSts(1);
		$this->send($session, array('func' => 'resume', 'para' => self::FOUR));
		$this->check('resume after the end starts a new game', 0, $session->play->getmGameEndSts());
	}

	/// 返事の形
	private function eventShapes()
	{
		$presenter = new ReversiJsonPresenter();
		$this->check('a reply without events', array('auth' => '[SUCCESS]', 'callbacks' => array()), $presenter->result());
		$presenter->viewMsgDlg('a', 'b');
		$presenter->drawSingle(1, 2, 3, 4, 5);
		$presenter->curColMsg('c');
		$presenter->curStsMsg('s');
		$presenter->wait(6);
		$presenter->lastMove(7, 8);
		$presenter->gameResult(4, 3, 1);
		$presenter->moves('1d2', true);
		$presenter->moves('', false);
		$this->check('the name and the parameters of every event', array(
			array('func' => 'ViewMsgDlg', 'param1' => 'a', 'param2' => 'b'),
			array('func' => 'DrawSingle', 'param1' => 1, 'param2' => 2, 'param3' => 3, 'param4' => 4, 'param5' => 5),
			array('func' => 'CurColMsg', 'param1' => 'c'),
			array('func' => 'CurStsMsg', 'param1' => 's'),
			array('func' => 'Wait', 'param1' => 6),
			array('func' => 'LastMove', 'param1' => 7, 'param2' => 8),
			array('func' => 'GameResult', 'param1' => 4, 'param2' => 3, 'param3' => 1),
			array('func' => 'Moves', 'param1' => '1d2', 'param2' => '1'),
			array('func' => 'Moves', 'param1' => '', 'param2' => ''),
		), $presenter->result()['callbacks']['funcs']);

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
		$this->check('the result reaches the page once', array(1, 4, 1), array(count($results), $results[0][1] ?? NULL, $results[0][2] ?? NULL));
	}

	/// Cookie から同じ対局を戻す。
	private function cookies()
	{
		$codec = new GameCookie();
		$play = $this->newGame(array('mMode' => 1, 'mType' => 0, 'mPlayer' => 3, 'mMasuCnt' => 8, 'mAssist' => 1, 'mGameSpd' => 2, 'mEndAnim' => 0));
		$this->check('a new game is written without moves', '2.1.0.3.1.2.0.8.0.', $codec->encode($play));
		$play->reversiPlay(1, 3);
		$this->check('a move is written as y and x', '2.1.0.3.1.2.0.8.0.13', $codec->encode($play));
		$play->undo();
		$this->check('an undo is written', '2.1.0.3.1.2.0.8.1.', $codec->encode($play));
		$this->check('no game is written as nothing', '', $codec->encode(NULL));

		$configs = array('four players' => array(1, 1, 8, 73), 'player 1' => array(0, 1, 8, 1), 'player 2' => array(0, 2, 10, 2), 'player 3' => array(0, 3, 6, 3), 'player 4' => array(0, 4, 16, 4));
		foreach ($configs as $name => $config) {
			list($mode, $player, $size, $seed) = $config;
			srand($seed);
			$play = $this->newGame(array('mMode' => $mode, 'mType' => 1, 'mPlayer' => $player, 'mMasuCnt' => $size, 'mGameSpd' => 0));
			$problems = array();
			$longest = 0;
			for ($i = 0; $play->getmGameEndSts() == 0 && $i < 300; $i++) {
				if ($i % 7 == 6) $play->undo();
				$value = $codec->encode($play);
				$longest = max($longest, strlen($value));
				// 盤の大きい対局は、戻すのに時間がかかるので間引く。
				if ($size < 16 || $i % 8 == 0) {
					$copy = $codec->decode($value);
					if ($this->state($play) !== $this->state($copy)) $problems[] = "$i: $value";
				}
				$count = $play->getmReversi()->getPointCnt($play->getmCurColor());
				$point = $play->getmReversi()->getPoint($play->getmCurColor(), rand(0, $count - 1));
				$last = $value . base_convert((string)$point->gety(), 10, 36) . base_convert((string)$point->getx(), 10, 36);
				$play->reversiPlay($point->gety(), $point->getx());
			}
			$this->check("$name: every position comes back", array(), $problems);
			$this->check("$name: the game ends and fits in a cookie", array(1, true), array($play->getmGameEndSts(), $longest < 600));
			$this->check("$name: an ended game is not written", '', $codec->encode($play));
			if ($mode == 1) $this->check("$name: moves that end the game are refused", NULL, $codec->decode($last));
		}
	}

	/// 壊れた、または書き換えられた Cookie
	private function badCookies()
	{
		$codec = new GameCookie();
		$good = '2.1.1.1.1.1.1.8.0.13';
		$this->check('the base of the bad values is good', true, $codec->decode($good) instanceof ReversiPlay);
		$bad = array(
			'empty' => '', 'list' => array($good), 'NULL' => NULL, 'other format' => '1.1.1.1.1.1.1.8.0.13', 'missing field' => '2.1.1.1.1.1.1.8.13', 'extra field' => '2.1.1.1.1.1.1.8.0.0.13',
			'mode' => '2.2.1.1.1.1.1.8.0.13', 'type' => '2.1.2.1.1.1.1.8.0.13', 'player 5' => '2.1.1.5.1.1.1.8.0.13', 'player 0' => '2.1.1.0.1.1.1.8.0.13', 'assist' => '2.1.1.1.2.1.1.8.0.13',
			'speed' => '2.1.1.1.1.3.1.8.0.13', 'animation' => '2.1.1.1.1.1.2.8.0.13', 'size' => '2.1.1.1.1.1.1.9.0.13', 'huge size' => '2.1.1.1.1.1.1.99999999999999999999.0.13', 'undone' => '2.1.1.1.1.1.1.8.2.13',
			'leading zero' => '2.01.1.1.1.1.1.8.0.13', 'sign' => '2.+1.1.1.1.1.1.8.0.13', 'upper case' => '2.1.1.1.1.1.1.8.0.1D', 'odd digits' => $good . '1', 'line feed' => $good . "\n",
			'outside the board' => '2.1.1.1.1.1.1.8.0.zz', 'just outside the board' => '2.1.1.1.1.1.1.8.0.83', 'occupied square' => '2.1.1.1.1.1.1.8.0.22', 'illegal move' => '2.1.1.1.1.1.1.8.0.12', 'same move twice' => $good . '13',
			'turn of a CPU player' => '2.0.1.1.1.1.1.8.0.13', 'missing opening of the CPU players' => '2.0.1.3.1.1.1.8.0.13', 'too long' => '2.1.1.1.1.1.1.8.0.' . str_repeat('13', 300),
		);
		foreach ($bad as $name => $value) $this->check("refuses $name", NULL, $codec->decode($value));
	}

	private function started()
	{
		$session = new TestGameServerSession();
		$this->send($session, array('func' => 'setSetting', 'para' => self::FOUR));
		return $session;
	}

	/// 送って、届いた通知を返す。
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

	/// 描いたマスの数と、そのうち石のある数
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

	private function check($name, $expected, $actual)
	{
		$this->_allCnt++;
		if ($expected === $actual) {
			$this->_curCnt++;
			echo " - [OK] $name SUCCESS\n";
		} else {
			echo " - [Error] $name expected " . substr(json_encode($expected, JSON_UNESCAPED_UNICODE), 0, 300) . " got " . substr(json_encode($actual, JSON_UNESCAPED_UNICODE), 0, 300) . " FAILUR\n";
		}
	}
}

////////////////////////////////////////////////////////////////////////////////
///	@class		TestGameServerSession
///	@brief		メモリに対局を置く、試験用のセッション
///
////////////////////////////////////////////////////////////////////////////////
class TestGameServerSession
{
	public $play = NULL;														//!< 対局
	public $saves = 0;															//!< 保存した回数

	/// 対局を返す。
	public function load()
	{
		return $this->play;
	}

	/// 対局を保存する。
	public function save($play)
	{
		$this->play = $play;
		$this->saves++;
	}
}

?>
