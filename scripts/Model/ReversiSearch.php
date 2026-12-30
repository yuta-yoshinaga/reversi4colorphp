<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiSearch.php
///	@brief			リバーシ試し打ちクラス実装ファイル
///	@author			Yuta Yoshinaga
///	@date			2026.12.30
///
////////////////////////////////////////////////////////////////////////////////

require_once("ReversiConst.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		ReversiSearch
///	@brief		CPU の手を、乱数で最後まで打つ試し打ちの勝率で選ぶクラス
///
/// 4 色では相手 3 人の出方を決めつけられないので、2 色版のような先読みは使わない。
///
////////////////////////////////////////////////////////////////////////////////
class ReversiSearch
{
	/// @brief 強い CPU が 1 手に試すマスの数。盤の大きさによらず同じにして、応答の時間を揃える。Java 版は 30 万だが、PHP では Render で 1 手に数秒かかるので減らした
	private const HARD_TRIES = 100000;
	/// @brief やや強い CPU が 1 手に試すマスの数
	private const FAIR_TRIES = 20000;
	/// @brief これより少なければ、試さずに乱数で選ぶ。大きな盤では全ての手を 1 回試すだけでも遅い
	private const MIN_TRIES = 5000;

	/// @brief 盤面の一辺のマス数
	private $_size;
	/// @brief 番兵を含む盤の幅
	private $_width;
	/// @brief 隣接マスを示す八方向の添字差
	private $_steps;
	/// @brief 今の盤面。盤の外は -1
	private $_start;
	/// @brief 今の盤面で空いているマス
	private $_empty;
	/// @brief 試したマスの数
	private $_tries = 0;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			コンストラクタ
	///	@fn				__construct($stones, $size)
	///	@param[in]		$stones			上の行から順に並べた石
	///	@param[in]		$size			盤の大きさ
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __construct($stones, $size)
	{
		$this->_size = $size;
		$this->_width = $size + 2;
		$width = $this->_width;
		$this->_steps = array(-$width - 1, -$width, -$width + 1, -1, 1, $width - 1, $width, $width + 1);
		$this->_start = array_fill(0, $width * $width, -1);
		$this->_empty = array();
		foreach ($stones as $square => $stone) {
			$at = $this->at($square);
			$this->_start[$at] = $stone;
			if ($stone == ReversiConst::$REVERSI_STS_NONE) $this->_empty[] = $at;
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			レベルに応じて試すマスの数を返す
	///	@fn				budget($level, $move)
	///	@param[in]		$level		CPU の強さ
	///	@param[in]		$move		同じ応答の中で CPU がもう打った手の数。人が飛ばされ続けても応答が遅くならないように減らす
	///	@return			試すマスの数
	///
	////////////////////////////////////////////////////////////////////////////////
	public static function budget($level, $move)
	{
		$tries = $level == ReversiConst::$DEF_TYPE_HARD ? self::HARD_TRIES : self::FAIR_TRIES;
		return $tries >> min(intdiv($move, ReversiConst::$REVERSI_STS_MAX - 1), 30);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			勝率が最も高い手を選ぶ
	///	@fn				best($moves, $color, $budget)
	///	@param[in]		$moves		置けるマス
	///	@param[in]		$color		手番の色
	///	@param[in]		$budget		試すマスの数
	///	@return			選んだマス
	///
	////////////////////////////////////////////////////////////////////////////////
	public function best($moves, $color, $budget)
	{
		if ($budget < self::MIN_TRIES) return $moves[rand(0, count($moves) - 1)];
		if (count($moves) == 1) return $moves[0];
		$points = array_fill(0, count($moves), 0);
		$this->_tries = 0;
		do {
			foreach ($moves as $i => $move) $points[$i] += $this->playout($this->at($move), $color);
		} while ($this->_tries < $budget);
		return $moves[array_search(max($points), $points, true)];
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			盤のマスを番兵付きの位置に変える
	///	@fn				at($square)
	///	@param[in]		$square		盤のマス
	///	@return			番兵付きの位置
	///
	////////////////////////////////////////////////////////////////////////////////
	private function at($square)
	{
		return (intdiv($square, $this->_size) + 1) * $this->_width + $square % $this->_size + 1;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			1 手打ってから、全員が乱数で最後まで打つ
	///	@fn				playout($first, $own)
	///	@param[in]		$first		最初に打つ位置
	///	@param[in]		$own		最初に打つ色
	///	@return			単独の 1 位なら 2、1 位を分け合えば 1、ほかは 0
	///
	////////////////////////////////////////////////////////////////////////////////
	private function playout($first, $own)
	{
		// *** 応答時間のほとんどをここで使うので、関数に分けず、局所変数だけで打つ *** //
		$board = $this->_start;
		$steps = $this->_steps;
		$max = ReversiConst::$REVERSI_STS_MAX;
		$free = $this->_empty;
		$left = count($free);
		$tries = 0;
		$color = $own;
		$from = array_search($first, $free, true);
		$skipped = 0;
		while ($skipped < $max) {
			$tries++;
			$chosen = -1;
			for ($n = 0; $n < $left; $n++) {
				$tries++;
				$at = $free[$from];
				foreach ($steps as $step) {
					$i = $at + $step;
					$stone = $board[$i];
					if ($stone <= 0 || $stone == $color) continue;
					do {
						$i += $step;
						$stone = $board[$i];
					} while ($stone > 0 && $stone != $color);
					if ($stone != $color) continue;
					for ($i -= $step; $i != $at; $i -= $step) $board[$i] = $color;
					$chosen = $from;
				}
				if ($chosen >= 0) break;
				if (++$from == $left) $from = 0;
			}
			if ($chosen < 0) {
				$skipped++;
			} else {
				$skipped = 0;
				$board[$at] = $color;
				$free[$chosen] = $free[--$left];
			}
			$color = $color % $max + 1;
			if ($left > 1) $from = mt_rand(0, $left - 1);
			else $from = 0;
		}
		$this->_tries += $tries;
		$stones = array_count_values($board);
		$count = $stones[$own] ?? 0;
		$points = 2;
		for ($other = 1; $other <= $max; $other++) {
			if ($other == $own) continue;
			$theirs = $stones[$other] ?? 0;
			if ($theirs > $count) return 0;
			if ($theirs == $count) $points = 1;
		}
		return $points;
	}
}

?>
