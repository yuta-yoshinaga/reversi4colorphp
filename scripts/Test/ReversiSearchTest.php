<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiSearch.php';
require_once __DIR__ . '/../Model/ReversiPlay.php';

final class ReversiSearchTest extends TestCase
{
	private function board(array $rows): array
	{
		$stones = array();
		foreach ($rows as $row) foreach (str_split($row) as $stone) $stones[] = $stone == '.' ? 0 : (int)$stone;
		return $stones;
	}

	/// 勝てる手を選ぶ。
	public function testTakesTheMoveThatWins(): void
	{
		$stones = $this->board(array('.22221', '111111', '222222', '222222', '222222', '12.111'));
		foreach (range(1, 20) as $seed) {
			srand($seed);
			self::assertSame(0, (new ReversiSearch($stones, 6))->best(array(0, 32), 1, 10000), "seed $seed, 0 first");
			srand($seed);
			self::assertSame(0, (new ReversiSearch($stones, 6))->best(array(32, 0), 1, 10000), "seed $seed, 32 first");
		}
	}

	/// 同率首位の手を負ける手より選ぶ。
	public function testPrefersASharedFirstPlaceToALoss(): void
	{
		$stones = $this->board(array('.22221', '112222', '122222', '122221', '212111', '12.111'));
		foreach (range(1, 20) as $seed) {
			srand($seed);
			self::assertSame(0, (new ReversiSearch($stones, 6))->best(array(32, 0), 1, 10000), "seed $seed");
		}
	}

	/// 唯一の合法手は予算がなくても選ぶ。
	public function testTheOnlyMoveIsTakenWithoutABudget(): void
	{
		$stones = $this->board(array('.21...', '......', '......', '......', '......', '......'));
		self::assertSame(0, (new ReversiSearch($stones, 6))->best(array(0), 1, 0));
	}

	/// 予算がレベルと同じ応答内の手数に応じて変わる。
	public function testBudget(): void
	{
		self::assertSame(100000, ReversiSearch::budget(2, 0));
		self::assertSame(100000, ReversiSearch::budget(2, 2));
		self::assertSame(50000, ReversiSearch::budget(2, 3));
		self::assertSame(0, ReversiSearch::budget(2, 1000));
		self::assertSame(20000, ReversiSearch::budget(3, 0));
	}

	/// 小さい予算は乱数、大きい予算は勝率で手を選ぶ。
	public function testBudgetsSelectMoves(): void
	{
		$stones = $this->board(array('.22221', '111111', '222222', '222222', '222222', '12.111'));
		$randomLosers = 0;
		for ($seed = 1; $seed <= 40; $seed++) {
			srand($seed);
			if ((new ReversiSearch($stones, 6))->best(array(0, 32), 1, 4999) === 32) $randomLosers++;
		}
		self::assertSame(true, $randomLosers > 0, 'a random losing move appears below the threshold');
		for ($seed = 1; $seed <= 40; $seed++) {
			srand($seed);
			self::assertSame(0, (new ReversiSearch($stones, 6))->best(array(0, 32), 1, 5000), "seed $seed at the threshold");
		}
	}

	/// 指定レベルを全席で対局させる。
	private function wins(int $level, int $others, int $games): float
	{
		$wins = 0.0;
		for ($game = 0; $game < $games; $game++) {
			$seat = $game % 4 + 1;
			srand(intdiv($game, 4) + 1);
			$setting = ReversiSetting::fromRequest(array('mMode' => 1, 'mType' => $others, 'mMasuCnt' => 8, 'mAssist' => 0, 'mEndAnim' => 0));
			$play = new ReversiPlay();
			$play->setmSetting($setting);
			foreach (array('DrawSingle', 'CurColMsg', 'CurStsMsg', 'Wait', 'LastMove', 'Moves') as $name) $play->{'set' . $name}(NULL);
			$play->reset();
			$board = $play->getmReversi();
			for ($color = 1; $board->getGameEndSts() == 0; $color = $color % 4 + 1) {
				if ($board->getColorEna($color) != 0) continue;
				$setting->setmType($color == $seat ? $level : $others);
				self::assertSame(1, $play->reversiPlayCpu($color, 1));
			}
			$most = max($board->getBetCnt(1), $board->getBetCnt(2), $board->getBetCnt(3), $board->getBetCnt(4));
			$shared = 0;
			for ($color = 1; $color <= 4; $color++) if ($board->getBetCnt($color) == $most) $shared++;
			if ($board->getBetCnt($seat) == $most) $wins += 1.0 / $shared;
		}
		return $wins / $games;
	}

	/// 各レベルが一つ前のレベルより強い。
	public function testEveryLevelIsStrongerThanTheOneBefore(): void
	{
		$normal = $this->wins(1, 0, 60);
		$hard = $this->wins(2, 1, 40);
		self::assertSame(true, $normal > 0.25, "normal over easy: $normal");
		self::assertSame(true, $hard > 0.25, "hard over normal: $hard");
	}
}
