<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Controller/GameCookie.php';
require_once __DIR__ . '/../Model/ReversiPlay.php';

final class GameCookieTest extends TestCase
{
	public static function roundTripCases(): array
	{
		return array('four players' => array('four players', array(1, 1, 8, 73)), 'player 1' => array('player 1', array(0, 1, 8, 1)), 'player 2' => array('player 2', array(0, 2, 10, 2)), 'player 3' => array('player 3', array(0, 3, 6, 3)), 'player 4' => array('player 4', array(0, 4, 16, 4)));
	}

	/// Cookie の符号化と復元を確認する。
	public function testCookies(): void
	{
		$codec = new GameCookie();
		$play = $this->newGame(array('mMode' => 1, 'mType' => 0, 'mPlayer' => 3, 'mMasuCnt' => 8, 'mAssist' => 1, 'mGameSpd' => 2, 'mEndAnim' => 0));
		self::assertSame('2.1.0.3.1.2.0.8.0.', $codec->encode($play), 'a new game is written without moves');
		$play->reversiPlay(1, 3);
		self::assertSame('2.1.0.3.1.2.0.8.0.13', $codec->encode($play), 'a move is written as y and x');
		$play->undo();
		self::assertSame('2.1.0.3.1.2.0.8.1.', $codec->encode($play), 'an undo is written');
		self::assertSame('', $codec->encode(NULL), 'no game is written as nothing');
		foreach (array(2, 3) as $type) {
			$typed = $this->newGame(array('mMode' => 1, 'mType' => $type, 'mPlayer' => 1, 'mMasuCnt' => 8));
			$typed->reversiPlay(1, 3);
			$restored = $codec->decode($codec->encode($typed));
			self::assertSame($type, $restored->getmSetting()->getmType(), "type $type comes back from a cookie");
		}

	}

	/// 各色構成の対局状態を Cookie で再現する。
	#[DataProvider('roundTripCases')]
	public function testRoundTripCases(string $name, array $config): void
	{
		list($mode, $player, $size, $seed) = $config;
		$codec = new GameCookie();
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
		self::assertSame(array(), $problems, "$name: every position comes back");
		self::assertSame(array(1, true), array($play->getmGameEndSts(), $longest < 600), "$name: the game ends and fits in a cookie");
		self::assertSame('', $codec->encode($play), "$name: an ended game is not written");
		if ($mode == 1) self::assertSame(NULL, $codec->decode($last), "$name: moves that end the game are refused");
	}

	/// 拒否対象の基準 Cookie が有効であることを確認する。
	public function testBadCookieProviderBaseIsValid(): void
	{
		self::assertSame(true, (new GameCookie())->decode('2.1.1.1.1.1.1.8.0.13') instanceof ReversiPlay, 'the base of the bad values is good');
	}

	/// 不正な Cookie を拒否することを確認する。
	#[DataProvider('rejectedValues')]
	public function testBadCookies($value, string $name): void
	{
		self::assertSame(NULL, (new GameCookie())->decode($value), "refuses $name");
	}

	public static function rejectedValues(): array
	{
		$good = '2.1.1.1.1.1.1.8.0.13';
		$bad = array(
			'empty' => '', 'list' => array($good), 'NULL' => NULL, 'other format' => '1.1.1.1.1.1.1.8.0.13', 'missing field' => '2.1.1.1.1.1.1.8.13', 'extra field' => '2.1.1.1.1.1.1.8.0.0.13',
			'mode' => '2.2.1.1.1.1.1.8.0.13', 'type' => '2.1.4.1.1.1.1.8.0.13', 'player 5' => '2.1.1.5.1.1.1.8.0.13', 'player 0' => '2.1.1.0.1.1.1.8.0.13', 'assist' => '2.1.1.1.2.1.1.8.0.13',
			'speed' => '2.1.1.1.1.3.1.8.0.13', 'animation' => '2.1.1.1.1.1.2.8.0.13', 'size' => '2.1.1.1.1.1.1.9.0.13', 'huge size' => '2.1.1.1.1.1.1.99999999999999999999.0.13', 'undone' => '2.1.1.1.1.1.1.8.2.13',
			'leading zero' => '2.01.1.1.1.1.1.8.0.13', 'sign' => '2.+1.1.1.1.1.1.8.0.13', 'upper case' => '2.1.1.1.1.1.1.8.0.1D', 'odd digits' => $good . '1', 'line feed' => $good . "\n",
			'outside the board' => '2.1.1.1.1.1.1.8.0.zz', 'just outside the board' => '2.1.1.1.1.1.1.8.0.83', 'occupied square' => '2.1.1.1.1.1.1.8.0.22', 'illegal move' => '2.1.1.1.1.1.1.8.0.12', 'same move twice' => $good . '13',
			'turn of a CPU player' => '2.0.1.1.1.1.1.8.0.13', 'missing opening of the CPU players' => '2.0.1.3.1.1.1.8.0.13', 'too long' => '2.1.1.1.1.1.1.8.0.' . str_repeat('13', 300),
		);
		$cases = array();
		foreach ($bad as $name => $value) $cases[$name] = array($value, $name);
		return $cases;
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
