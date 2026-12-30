<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiPlay.php';

final class WholeGameTest extends TestCase
{
	private array $draws = array();

	public static function gameCases(): array
	{
		return array(
			'easy CPU 8x8' => array(0, 0, 1, 8, 20),
			'normal CPU 8x8' => array(0, 1, 1, 8, 20),
			'normal CPU 8x8 as player 2' => array(0, 1, 2, 8, 10),
			'normal CPU 8x8 as player 3' => array(0, 1, 3, 8, 10),
			'normal CPU 8x8 as player 4' => array(0, 1, 4, 8, 10),
			'normal CPU 16x16' => array(0, 1, 1, 16, 2),
			'four players 8x8' => array(1, 1, 1, 8, 20),
		);
	}

	public static function assistCases(): array
	{
		return array('assist on' => array(1, true), 'assist off' => array(0, false));
	}

	/// 旧テストの各設定で指定回数の対局が終局することを確認する。
	#[DataProvider('gameCases')]
	public function testGamesReachTheEnd(int $mode, int $type, int $player, int $size, int $games): void
	{
		$problems = array();
		for ($seed = 0; $seed < $games; $seed++) {
			try {
				$problem = $this->playOut($mode, $type, $player, $size, $seed);
			} catch (\Throwable $error) {
				$problem = basename($error->getFile()) . ':' . $error->getLine() . ' ' . $error->getMessage();
			}
			if ($problem !== '') $problems[] = 'seed ' . $seed . ' ' . $problem;
		}
		self::assertSame(array(), $problems);
	}

	/// 乱数種0から99までプレイヤー1が先に打つことを確認する。
	public function testPlayerOneOpensBeforePlayerTwo(): void
	{
		$problems = array();
		for ($seed = 0; $seed < 100; $seed++) {
			srand($seed);
			$play = $this->newPlay(0, 0, 2, 8, 0);
			if ($play->getmReversi()->getHistoryCnt() != 1) $problems[] = 'seed ' . $seed . ' player 1 did not open';
		}
		self::assertSame(array(), $problems);
	}

	/// アシスト設定どおり着手前に印が消えることを確認する。
	#[DataProvider('assistCases')]
	public function testAssistMarksAreErasedBeforeMove(int $assist, bool $expected): void
	{
		$play = $this->newPlay(1, 1, 1, 8, $assist);
		$this->draws = array();
		$play->reversiPlay(1, 3);
		$erased = count(array_unique(array_slice($this->draws, 0, 64))) == 64;
		self::assertSame($expected, $erased);
	}

	/// 旧テストの設定でプレイを初期化する。
	private function newPlay(int $mode, int $type, int $player, int $size, int $assist): ReversiPlay
	{
		$play = new ReversiPlay();
		foreach (array('setViewMsgDlg', 'setCurColMsg', 'setCurStsMsg', 'setWait') as $setter) {
			$delegate = new Delegate();
			$delegate->add(function () {});
			$play->$setter($delegate);
		}
		$delegate = new Delegate();
		$delegate->add(function ($y, $x, $sts, $bk, $text) { $this->draws[] = $y . ',' . $x; });
		$play->setDrawSingle($delegate);
		$setting = new ReversiSetting();
		$setting->setmMode($mode);
		$setting->setmType($type);
		$setting->setmPlayer($player);
		$setting->setmMasuCnt($size);
		$setting->setmAssist($assist);
		$play->setmSetting($setting);
		$play->reset();
		return $play;
	}

	/// 一局を旧テストの手順で終局まで進め、未終局なら理由を返す。
	private function playOut(int $mode, int $type, int $player, int $size, int $seed): string
	{
		srand($seed);
		$this->draws = array();
		$play = $this->newPlay($mode, $type, $player, $size, 0);
		for ($turn = 0; $turn < $size * $size; $turn++) {
			if ($play->getmGameEndSts() == 1) return '';
			$moves = $this->legalMoves($play, $size);
			if (count($moves) == 0) return 'turn ' . $turn . ': the player has no move but the game goes on';
			$move = $moves[rand(0, count($moves) - 1)];
			$play->reversiPlay($move[0], $move[1]);
		}
		return ($play->getmGameEndSts() == 1) ? '' : 'the game does not end';
	}

	/// 現在の色が置ける座標を列挙する。
	private function legalMoves(ReversiPlay $play, int $size): array
	{
		$moves = array();
		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) {
				if ($play->getmReversi()->getMasuStsEna($play->getmCurColor(), $y, $x) != 0) $moves[] = array($y, $x);
			}
		}
		return $moves;
	}
}
