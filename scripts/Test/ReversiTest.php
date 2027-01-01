<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/Reversi.php';

final class ReversiTest extends TestCase
{
	private Reversi $board;

	protected function setUp(): void
	{
		$this->board = new Reversi(20, 20);
	}

	public static function legacyMethodCases(): array
	{
		return array(
			array('getMasuSts', array(9, 9), 'same', 0),
			array('getMasuStsOld', array(9, 9), 'same', 0),
			array('getMasuStsEna', array(2, 9, 9), 'different', 1),
			array('getMasuStsCnt', array(2, 9, 9), 'same', 0),
			array('getColorEna', array(2), 'same', 0),
			array('getGameEndSts', array(), 'same', 0),
			array('setMasuSts', array(2, 0, 0), 'same', -1),
			array('setMasuStsForcibly', array(2, 0, 0), 'same', 0),
			array('setMasuCnt', array(18), 'same', 0),
			array('getPoint', array(2, 0), 'notNull', null),
			array('getPointCnt', array(2), 'notZero', 0),
			array('getBetCnt', array(2), 'same', 4),
			array('getPassEna', array(2, 9, 9), 'same', 0),
			array('getHistory', array(0), 'notNull', null),
			array('getHistoryCnt', array(), 'same', 0),
			array('getPointAnz', array(2, 9, 9), 'notNull', null),
			array('checkEdge', array(2, 0, 1), 'same', 0),
			array('getEdgeSideZero', array(0, 0), 'same', 0),
			array('getEdgeSideOne', array(0, 1), 'same', 0),
			array('getEdgeSideTwo', array(0, 2), 'same', 0),
			array('getEdgeSideThree', array(0, 3), 'same', 0),
		);
	}

	public static function getters(): array
	{
		$cases = array(
			array('getmMasuSts', null), array('getmMasuStsOld', null),
		);
		foreach (array('B', 'W', 'L', 'R') as $color) {
			foreach (array('StsEna', 'StsCnt', 'StsPass', 'StsAnz', 'Point') as $field) $cases[] = array('getmMasu' . $field . $color, null);
			$cases[] = array('getmMasuPointCnt' . $color, 8);
			$cases[] = array('getmMasuBetCnt' . $color, 4);
		}
		$cases[] = array('getmMasuCnt', 20);
		$cases[] = array('getmMasuCntMax', 20);
		$cases[] = array('getmMasuHistCur', 0);
		$cases[] = array('getmMasuHist', null);
		return $cases;
	}

	public static function setters(): array
	{
		$cases = array(array('getmMasuSts', 'setmMasuSts'), array('getmMasuStsOld', 'setmMasuStsOld'));
		foreach (array('B', 'W', 'L', 'R') as $color) {
			foreach (array('StsEna', 'StsCnt', 'StsPass', 'StsAnz', 'Point', 'PointCnt', 'BetCnt') as $field) $cases[] = array('getmMasu' . $field . $color, 'setmMasu' . $field . $color);
		}
		$cases[] = array('getmMasuCnt', 'setmMasuCnt');
		$cases[] = array('getmMasuCntMax', 'setmMasuCntMax');
		$cases[] = array('getmMasuHistCur', 'setmMasuHistCur');
		$cases[] = array('getmMasuHist', 'setmMasuHist');
		return $cases;
	}

	/// コンストラクタが Reversi を生成することを確認する。
	public function testConstructsBoard(): void
	{
		self::assertSame(true, $this->board instanceof Reversi);
	}

	/// 初期状態の各 getter が旧テストの値を返すことを確認する。
	#[DataProvider('getters')]
	public function testInitialGetters(string $getter, mixed $expected): void
	{
		$value = $this->board->$getter();
		if ($expected === null) self::assertSame(false, $value === null);
		else self::assertSame($expected, $value);
	}

	/// 各 setter が設定した値を getter から返すことを確認する。
	#[DataProvider('setters')]
	public function testSetters(string $getter, string $setter): void
	{
		$value = array('changed' => $setter);
		$this->board->$setter($value);
		self::assertSame($value, $this->board->$getter());
	}

	/// reset が石数、パス盤、履歴位置と旧盤を初期化することを確認する。
	public function testResetInitializesBoardState(): void
	{
		$this->board->reset();
		$empty = 0;
		$passB = 0;
		$passW = 0;
		foreach ($this->board->getmMasuSts() as $row) foreach ($row as $cell) if ($cell === ReversiConst::$REVERSI_STS_NONE) $empty++;
		foreach ($this->board->getmMasuStsPassB() as $row) foreach ($row as $cell) if ($cell === 0) $passB++;
		foreach ($this->board->getmMasuStsPassW() as $row) foreach ($row as $cell) if ($cell === 0) $passW++;
		self::assertSame(384, $empty);
		self::assertSame(400, $passB);
		self::assertSame(400, $passW);
		self::assertSame(0, $this->board->getmMasuHistCur());
		self::assertSame($this->board->getmMasuSts(), $this->board->getmMasuStsOld());
	}

	/// AnalysisReversi を4色のパス状態で呼び出せることを確認する。
	public function testAnalysisReversiAcceptsFourPassFlags(): void
	{
		$this->board->reset();
		$this->board->AnalysisReversi(1, 1, 1, 1);
		self::assertSame(0, $this->board->getmMasuHistCur());
	}

	/// 各盤面メソッドの旧テストの戻り値を確認する。
	#[DataProvider('legacyMethodCases')]
	public function testLegacyMethodResults(string $method, array $arguments, string $comparison, mixed $expected): void
	{
		$this->board->reset();
		if ($method === 'getPoint' || $method === 'getPointCnt' || $method === 'getBetCnt' || $method === 'getPassEna' || $method === 'getHistory' || $method === 'getHistoryCnt' || $method === 'getPointAnz' || $method === 'checkEdge' || str_starts_with($method, 'getEdgeSide')) $this->board->setMasuCnt(18);
		$value = $this->board->$method(...$arguments);
		if ($comparison === 'same') self::assertSame($expected, $value);
		elseif ($comparison === 'different') self::assertSame(true, $value !== $expected);
		elseif ($comparison === 'notNull') self::assertSame(false, $value === null);
		else self::assertSame(true, $value !== $expected);
	}

	/// ポイントと履歴の番号は、マスの数より小さいものだけを受け付ける。
	public function testPointAndHistoryNumbersStopBeforeTheSquareCount(): void
	{
		foreach (array(6, 8) as $max) {
			$board = new Reversi(6, $max);
			foreach (array(1, 2, 3, 4) as $color) {
				self::assertSame(null, $board->getPoint($color, -1), "max $max, color $color");
				self::assertInstanceOf(ReversiPoint::class, $board->getPoint($color, 35), "max $max, color $color");
				self::assertSame(null, $board->getPoint($color, 36), "max $max, color $color");
			}
			self::assertSame(null, $board->getHistory(-1), "max $max");
			self::assertInstanceOf(ReversiHistory::class, $board->getHistory(35), "max $max");
			self::assertSame(null, $board->getHistory(36), "max $max");
		}
	}
}
