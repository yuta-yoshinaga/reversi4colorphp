<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestGameFlow.php
///	@brief			手順、待った、再描画、対局結果のテストドライバー
///	@author			Yuta Yoshinaga
///	@date			2026.12.30
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Model/ReversiPlay.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		TestGameFlow
///	@brief		手順、待った、再描画、対局結果のテストドライバー
///
////////////////////////////////////////////////////////////////////////////////
class TestGameFlow
{
	private $_allCnt = 0;
	private $_curCnt = 0;
	private $_events = array();													//!< 通知の記録

	/// 8x8 の開始時の盤
	private const START = array("00000000", "00000000", "00124300", "00213400", "00132400", "00314200", "00000000", "00000000");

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
		echo "[TestGameFlow] Start\n";
		$this->squares();
		$this->corners();
		$this->openings();
		$this->notifications();
		$this->intervals();
		$this->results();
		$this->continuing();
		$this->undoing();
		$this->ending();
		echo "[TestGameFlow] End $this->_curCnt / $this->_allCnt " . ($this->_curCnt === $this->_allCnt ? "SUCCESS" : "FAILUR") . "\n\n";
	}

	/// 盤を小さくしたあと、前の盤で置けたマスが盤の外に残らない。
	private function squares()
	{
		$board = new Reversi(20, 20);
		$board->setMasuCnt(16);
		$board->reset();
		$stale = array();
		foreach (array('B', 'W', 'L', 'R') as $index => $name) {
			foreach ($board->{"getmMasuStsEna" . $name}() as $y => $row) {
				foreach ($row as $x => $value) if ($value != 0) $stale[] = array($index + 1, $y, $x);
			}
		}
		$edge = 0;
		$problems = array();
		foreach (array(8, 10, 12, 14) as $size) {
			$board->setMasuCnt(16);
			$board->reset();
			$board->setMasuCnt($size);
			$board->reset();
			foreach ($stale as $square) {
				list($color, $y, $x) = $square;
				if (max($y, $x) != $size) continue;
				$edge++;
				$got = array($board->getMasuSts($y, $x), $board->getMasuStsOld($y, $x), $board->getMasuStsEna($color, $y, $x), $board->getMasuStsCnt($color, $y, $x), $board->getPassEna($color, $y, $x), $board->getPointAnz($color, $y, $x), $board->setMasuSts($color, $y, $x));
				if ($got !== array(-1, -1, 0, -1, 0, NULL, -1)) $problems[] = "$size: $color $y $x " . json_encode($got);
			}
		}
		$this->check('the check of outside squares has squares to look at', true, $edge > 0);
		$this->check('a square outside the smaller board is never legal', array(), $problems);
	}

	/// 角の隣の判定が、盤を裏返しても変わらない。
	private function corners()
	{
		$this->check('near the right corner with the own stone in the far corner', 1, $this->edge("12222200", 0, 6, false));
		$this->check('near the left corner with the own stone in the far corner', 1, $this->edge("00222221", 0, 1, false));
		$this->check('near the lower corner with the own stone in the far corner', 1, $this->edge("13333300", 6, 0, true));
		$this->check('an opponent behind the own stone is not safe', 0, $this->edge("41222200", 0, 6, false));
		$turns = array(
			function($y, $x){ return array($y, 7 - $x); },
			function($y, $x){ return array(7 - $y, $x); },
			function($y, $x){ return array($x, $y); },
		);
		srand(8);
		$problems = array();
		$safe = 0;
		for ($n = 0; $n < 60; $n++) {
			$stones = array();
			for ($y = 0; $y < 8; $y++) for ($x = 0; $x < 8; $x++) $stones[$y][$x] = (rand(0, 9) == 0) ? 0 : (rand(0, 1) == 0 ? 1 : rand(2, 4));
			$original = $this->boardOf($stones);
			foreach ($turns as $index => $turn) {
				$turned = array();
				for ($y = 0; $y < 8; $y++) for ($x = 0; $x < 8; $x++) {
					list($ty, $tx) = $turn($y, $x);
					$turned[$ty][$tx] = $stones[$y][$x];
				}
				$other = $this->boardOf($turned);
				for ($y = 0; $y < 8; $y++) for ($x = 0; $x < 8; $x++) {
					if ($original->getEdgeSideOne($y, $x) != 0) continue;
					list($ty, $tx) = $turn($y, $x);
					$safe += $original->checkEdge(1, $y, $x);
					if ($original->checkEdge(1, $y, $x) !== $other->checkEdge(1, $ty, $tx)) $problems[] = "$n $index $y,$x";
				}
			}
		}
		$this->check('some squares next to a corner are safe', true, $safe > 0);
		$this->check('a mirrored board gets the same answer next to a corner', array(), $problems);
	}

	/// 必ずプレイヤー1から順に打つ。
	private function openings()
	{
		foreach (array(1 => array(), 2 => array(1), 3 => array(1, 2), 4 => array(1, 2, 3)) as $player => $colors) {
			$problems = array();
			foreach (array(0, 1) as $type) {
				for ($seed = 0; $seed < 20; $seed++) {
					srand($seed);
					$play = $this->newGame(array('mMode' => 0, 'mType' => $type, 'mPlayer' => $player, 'mMasuCnt' => 8));
					$got = array_map(function($move){ return $move[0]; }, $this->history($play));
					if ($got !== $colors || $play->getmCurColor() !== $player) $problems[] = "type $type seed $seed " . json_encode($got);
				}
			}
			$this->check("the CPU players before player $player open the game in order", array(), $problems);
		}
		// CPU 3 人の初手だけで赤の石がなくなることがある (8x8 の種 73 と 151、6x6 の種 119 など)。そのときは選び直す。
		foreach (array(6, 8) as $size) {
			$problems = array();
			for ($seed = 0; $seed < 200; $seed++) {
				srand($seed);
				$play = $this->newGame(array('mMode' => 0, 'mType' => 1, 'mPlayer' => 4, 'mMasuCnt' => $size));
				$colors = array_map(function($move){ return $move[0]; }, $this->history($play));
				if ($colors !== array(1, 2, 3) || $play->getmCurColor() !== 4 || $play->getmReversi()->getColorEna(4) !== 0) $problems[] = "seed $seed " . json_encode($colors);
			}
			$this->check("red can always move after the opening on $size", array(), $problems);
		}
		$play = $this->newGame(array('mMode' => 1, 'mPlayer' => 3, 'mMasuCnt' => 8));
		$this->check('four players start with player 1 whatever the color setting', array(1, 0), array($play->getmCurColor(), $play->getmReversi()->getHistoryCnt()));
		$this->check('the start of 8x8', self::START, $this->rows($play));
	}

	/// 最後の手と手順の通知
	private function notifications()
	{
		$play = $this->newGame(array('mMode' => 1, 'mMasuCnt' => 8, 'mAssist' => 0));
		$this->check('a new game has no last move', array(array(-1, -1)), $this->sent('LastMove'));
		$this->check('a new game has no moves', array(array('', false)), $this->sent('Moves'));
		$this->clear();
		$play->reversiPlay(1, 3);
		$this->check('the last move', array(array(1, 3)), $this->sent('LastMove'));
		$this->check('the moves after one move', array(array('1d2', true)), $this->sent('Moves'));
		$this->check('the board after one move', array("00000000", "00010000", "00114300", "00213400", "00132400", "00314200", "00000000", "00000000"), $this->rows($play));
		$this->clear();
		$play->reversiPlay(0, 0);
		$this->check('an illegal move is refused', array(array('エラー', 'そのマスには置けません。')), $this->sent('ViewMsgDlg'));
		$this->check('an illegal move keeps the moves', array(array(), array(array('1d2', true))), array($this->sent('LastMove'), $this->sent('Moves')));

		srand(3);
		$play = $this->newGame(array('mMode' => 0, 'mType' => 0, 'mPlayer' => 4, 'mMasuCnt' => 16, 'mAssist' => 0));
		$opening = $this->history($play);
		$this->check('the last opening move of the CPU is marked', array(array($opening[2][1], $opening[2][2])), $this->sent('LastMove'));
		$this->check('the moves of the CPU alone cannot be taken back', array(array($this->text($opening), false)), $this->sent('Moves'));
		$this->clear();
		$this->playFirst($play);
		$moves = $this->history($play);
		$this->check('one move and three answers', 7, count($moves));
		$this->check('each move of a round is marked in turn', array_map(function($move){ return array($move[1], $move[2]); }, array_slice($moves, 3)), $this->sent('LastMove'));
		$this->check('the moves are sent once after the answers', array(array($this->text($moves), true)), $this->sent('Moves'));
	}

	/// 速さから間隔を決める。
	private function intervals()
	{
		foreach (array(0 => array(0, 0, 15, 3), 1 => array(50, 500, 46, 11), 2 => array(100, 1000, 93, 23)) as $speed => $want) {
			foreach (array(8 => $want[2], 16 => $want[3]) as $size => $end) {
				$setting = $this->newGame(array('mGameSpd' => $speed, 'mMasuCnt' => $size, 'mEndDrawInterVal' => 9999))->getmSetting();
				$this->check("intervals of speed $speed on $size", array($want[0], $want[1], $end), array($setting->getmPlayDrawInterVal(), $setting->getmPlayCpuInterVal(), $setting->getmEndDrawInterVal()));
			}
		}
	}

	/// 勝敗。最多が一人なら勝ち、同数の最多に自分が入れば引き分け、入らなければ負け。
	private function results()
	{
		$win = 'あなたの勝ちです。';
		$loss = 'あなたの負けです。';
		$draw = '引き分けです。';
		$cases = array(
			array(0, 1, array(30, 20, 10, 4), 1, $win), array(0, 1, array(20, 30, 10, 4), 2, $loss), array(0, 1, array(4, 10, 20, 30), 4, $loss),
			array(0, 2, array(20, 30, 10, 4), 2, $win), array(0, 3, array(4, 10, 30, 20), 3, $win), array(0, 4, array(4, 10, 20, 30), 4, $win),
			array(0, 1, array(20, 20, 14, 10), 0, $draw), array(0, 4, array(20, 10, 14, 20), 0, $draw), array(0, 3, array(20, 4, 20, 20), 0, $draw),
			array(0, 1, array(4, 20, 20, 10), 2, $loss), array(0, 1, array(4, 10, 25, 25), 3, $loss), array(0, 4, array(20, 10, 20, 14), 1, $loss),
			array(0, 2, array(16, 16, 16, 16), 0, $draw), array(0, 1, array(0, 64, 0, 0), 2, $loss),
			array(1, 1, array(30, 20, 10, 4), 1, 'プレイヤー1の勝ちです。'), array(1, 1, array(4, 30, 20, 10), 2, 'プレイヤー2の勝ちです。'),
			array(1, 2, array(4, 10, 30, 20), 3, 'プレイヤー3の勝ちです。'), array(1, 1, array(4, 10, 20, 30), 4, 'プレイヤー4の勝ちです。'),
			array(1, 1, array(4, 25, 25, 10), 0, $draw), array(1, 1, array(16, 16, 16, 16), 0, $draw),
		);
		foreach ($cases as $case) {
			list($mode, $player, $stones, $winner, $text) = $case;
			foreach (array(0, 1) as $undone) {
				$play = $this->newGame(array('mMode' => $mode, 'mType' => 1, 'mPlayer' => $player, 'mMasuCnt' => 8));
				foreach (array('B', 'W', 'L', 'R') as $index => $name) $play->getmReversi()->{"setmMasuBetCnt" . $name}($stones[$index]);
				$play->setmUndone($undone);
				$this->clear();
				$play->sendResult();
				$counted = ($mode == 0 && $undone == 0);
				$note = ($mode == 0 && $undone == 1) ? "\n待ったを使ったので、戦績には数えません。" : '';
				$score = "プレイヤー1 = $stones[0] プレイヤー2 = $stones[1] プレイヤー3 = $stones[2] プレイヤー4 = $stones[3]\n";
				$name = "mode $mode player $player undone $undone " . implode('-', $stones);
				$this->check("$name: result", array(array($winner, $counted ? $player : 0, $counted ? 1 : 0)), $this->sent('GameResult'));
				$this->check("$name: message", array(array('ゲーム終了', $score . $text . $note)), $this->sent('ViewMsgDlg'));
			}
		}
		$play = $this->newGame(array('mMode' => 0, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 8));
		$this->clear();
		$play->sendResult();
		$got = $this->sent('GameResult');
		$this->check('the weak level is reported as 0', array(2, 0), array($got[0][1], $got[0][2]));
	}

	/// 続けられる設定と、続けたときに変わるもの
	private function continuing()
	{
		$base = array('mMode' => 0, 'mType' => 1, 'mPlayer' => 2, 'mAssist' => 1, 'mGameSpd' => 1, 'mEndAnim' => 1, 'mMasuCnt' => 10, 'mPlayerColor3' => '#123456');
		srand(5);
		$play = $this->newGame($base);
		$this->playFirst($play);
		$cases = array(
			array(array(), true), array(array('mAssist' => 0), true), array(array('mGameSpd' => 2), true), array(array('mEndAnim' => 0), true),
			array(array('mPlayerColor3' => '#000000', 'mTheme' => 'Yeti'), true),
			array(array('mMode' => 1), false), array(array('mType' => 0), false), array(array('mPlayer' => 3), false), array(array('mMasuCnt' => 8), false),
		);
		foreach ($cases as $case) $this->check('can continue with ' . json_encode($case[0]), $case[1], $play->canContinue(ReversiSetting::fromRequest(array_merge($base, $case[0]))));

		$before = $this->state($play);
		$this->clear();
		$play->continueWith(ReversiSetting::fromRequest(array_merge($base, array('mAssist' => 0, 'mGameSpd' => 0, 'mEndAnim' => 0, 'mPlayerColor3' => '#654321'))));
		$setting = $play->getmSetting();
		$this->check('continuing keeps the game', $before, $this->state($play));
		$this->check('continuing takes the other settings', array(0, 0, 0, '#654321', 0, 0, 10), array($setting->getmAssist(), $setting->getmGameSpd(), $setting->getmEndAnim(), $setting->getmPlayerColor3(), $setting->getmPlayDrawInterVal(), $setting->getmPlayCpuInterVal(), $setting->getmEndDrawInterVal()));
		$this->check('continuing without assist leaves no marks', array(100, 0), $this->marks());
		$this->clear();
		$play->continueWith(ReversiSetting::fromRequest($base));
		$this->check('continuing with assist marks every legal square', array(100, $play->getmReversi()->getPointCnt(2)), $this->marks());
		$this->checkDrawing('redraw', $play);
		$play->setmGameEndSts(1);
		$this->check('an ended game cannot continue', false, $play->canContinue(ReversiSetting::fromRequest($base)));

		// セッションに保存しても、待ったを使ったことが残る。
		$play = $this->newGame($base);
		$this->playFirst($play);
		$play->undo();
		$copy = unserialize(serialize($play));
		$this->check('a stored game is the same game', array($this->state($play), 1), array($this->state($copy), $copy->getmUndone()));
		$play->reset();
		$this->check('a reset forgets the undo', 0, $play->getmUndone());
	}

	/// 待った。人間の番だった局面を、逆の順にすべて戻れる。
	private function undoing()
	{
		$configs = array('four players' => array(1, 1, 73), 'player 1' => array(0, 1, 1), 'player 2' => array(0, 2, 2), 'player 3' => array(0, 3, 3), 'player 4' => array(0, 4, 4));
		foreach ($configs as $name => $config) {
			list($mode, $player, $seed) = $config;
			srand($seed);
			$play = $this->newGame(array('mMode' => $mode, 'mType' => 1, 'mPlayer' => $player, 'mMasuCnt' => 8, 'mAssist' => 1));
			$states = array();
			$passes = 0;
			while ($play->getmGameEndSts() == 0 && count($states) < 40) {
				$states[] = $this->state($play);
				$count = $play->getmReversi()->getPointCnt($play->getmCurColor());
				$point = $play->getmReversi()->getPoint($play->getmCurColor(), rand(0, $count - 1));
				$play->reversiPlay($point->gety(), $point->getx());
			}
			if ($play->getmGameEndSts() != 0) {
				// 終局後の待ったは描くだけなので、最後の手の手前からやり直す。
				$this->check("$name: the end cannot be taken back", -1, $play->movesToKeep());
				$last = array_pop($states);
				$play = ReversiPlay::fromMoves($play->getmSetting(), array_map(function($move){ return array($move[1], $move[2]); }, $last['moves']), 0);
				$this->check("$name: the last position is rebuilt", $last, $this->state($play));
				$this->listen($play);
			}
			foreach ($this->history($play) as $index => $move) if ($index > 0 && $move[0] != $this->history($play)[$index - 1][0] % 4 + 1) $passes++;
			if ($mode == 1) $this->check("$name: the game has a pass inside", true, $passes > 0);
			$problems = array();
			while (count($states) > 0) {
				$want = array_pop($states);
				if ($want === $this->state($play)) continue;
				$this->clear();
				srand(11);
				$play->undo();
				if (rand() !== $this->firstRandom(11)) $problems[] = count($states) . ': used a random number';
				if ($this->state($play) !== $want) $problems[] = count($states) . ': another position';
				if ($this->sent('Moves') !== array(array($this->text($want['moves']), count($states) > 0))) $problems[] = count($states) . ': wrong Moves';
				if ($play->getmUndone() !== 1) $problems[] = count($states) . ': the undo is not remembered';
			}
			$this->check("$name: undo goes back through every position", array(), $problems);
			$this->checkDrawing("$name after undo", $play);
			$before = $this->state($play);
			$play->undo();
			$this->check("$name: nothing left to take back", array($before, -1), array($this->state($play), $play->movesToKeep()));
		}
		$play = $this->newGame(array('mMode' => 1, 'mMasuCnt' => 8));
		$play->undo();
		$this->check('an undo that takes nothing back is not counted', 0, $play->getmUndone());
	}

	/// 終局の通知と、終局後の描き直し
	private function ending()
	{
		foreach (array(array(6, 0), array(8, 0), array(8, 1)) as $case) {
			list($size, $anim) = $case;
			foreach (array(array(1, 1), array(0, 3)) as $players) {
				srand(21);
				$play = $this->newGame(array('mMode' => $players[0], 'mType' => 1, 'mPlayer' => $players[1], 'mMasuCnt' => $size, 'mEndAnim' => $anim, 'mAssist' => 1));
				$turns = 0;
				while ($play->getmGameEndSts() == 0 && $turns++ < 400) {
					$this->clear();
					$this->playFirst($play);
				}
				$name = "size $size animation $anim mode $players[0]";
				$board = $play->getmReversi();
				$counts = array($board->getBetCnt(1), $board->getBetCnt(2), $board->getBetCnt(3), $board->getBetCnt(4));
				$this->check("$name: the game ends", 1, $play->getmGameEndSts());
				$result = $this->sent('GameResult');
				$dialog = $this->sent('ViewMsgDlg');
				$this->check("$name: one result and one message", array(1, 1), array(count($result), count($dialog)));
				$this->check("$name: the best count wins", max($counts), $result[0][0] == 0 ? max($counts) : $counts[$result[0][0] - 1]);
				$last = $this->sent('LastMove');
				$history = $this->history($play);
				$final = end($history);
				$this->check("$name: the last move is marked unless the stones were sorted", $anim ? array(-1, -1) : array($final[1], $final[2]), end($last));
				$this->check("$name: the moves stay readable and final", array(array($this->text($history), false)), $this->sent('Moves'));
				$stones = $this->rows($play);
				foreach (array('redraw', 'undo') as $command) {
					$this->clear();
					$play->$command();
					$this->check("$name: $command after the end sends the result again", array($result, $dialog), array($this->sent('GameResult'), $this->sent('ViewMsgDlg')));
					$this->check("$name: $command after the end keeps the board and marks nothing", array($stones, array($size * $size, 0)), array($this->rows($play), $this->marks()));
				}
				$this->clear();
				$play->reversiPlay(0, 0);
				$this->check("$name: a move after the end changes nothing", array($stones, array()), array($this->rows($play), $this->sent('GameResult')));
			}
		}
	}

	/// 描き直しの通知が、いまの盤と一致する。
	private function checkDrawing($name, $play)
	{
		$this->clear();
		$play->redraw();
		$size = $play->getmSetting()->getmMasuCnt();
		$drawn = array();
		foreach ($this->sent('DrawSingle') as $event) $drawn[$event[0]][$event[1]] = $event[2];
		$rows = array();
		for ($y = 0; $y < $size; $y++) {
			$rows[$y] = '';
			for ($x = 0; $x < $size; $x++) $rows[$y] .= isset($drawn[$y][$x]) ? $drawn[$y][$x] : '?';
		}
		$history = $this->history($play);
		$last = count($history) > 0 ? array(end($history)[1], end($history)[2]) : array(-1, -1);
		$this->check("$name: every square is drawn as it is", $this->rows($play), $rows);
		$this->check("$name: the last move and the moves are sent once", array(array($last), 1), array($this->sent('LastMove'), count($this->sent('Moves'))));
		$this->check("$name: turn and score are sent once", array(1, 1), array(count($this->sent('CurColMsg')), count($this->sent('CurStsMsg'))));
	}

	/// 最後に描いたマスの数と、そのうち置ける印の付いた数
	private function marks()
	{
		$marks = array();
		foreach ($this->sent('DrawSingle') as $event) $marks[$event[0] . ',' . $event[1]] = $event[3];
		return array(count($marks), count(array_filter($marks)));
	}

	private function firstRandom($seed)
	{
		srand($seed);
		return rand();
	}

	private function newGame($data)
	{
		$play = new ReversiPlay();
		$play->setmSetting(ReversiSetting::fromRequest($data));
		$this->listen($play);
		$this->clear();
		$play->reset();
		return $play;
	}

	private function listen($play)
	{
		foreach (array('ViewMsgDlg', 'DrawSingle', 'CurColMsg', 'CurStsMsg', 'Wait', 'LastMove', 'GameResult', 'Moves') as $name) {
			$delegate = new Delegate();
			$delegate->add(function() use ($name) { $this->_events[] = array($name, func_get_args()); });
			$play->{"set" . $name}($delegate);
		}
	}

	private function clear()
	{
		$this->_events = array();
	}

	private function sent($name)
	{
		$found = array();
		foreach ($this->_events as $event) if ($event[0] === $name) $found[] = $event[1];
		return $found;
	}

	private function playFirst($play)
	{
		$point = $play->getmReversi()->getPoint($play->getmCurColor(), 0);
		$play->reversiPlay($point->gety(), $point->getx());
	}

	private function history($play)
	{
		$moves = array();
		for ($i = 0; $i < $play->getmReversi()->getHistoryCnt(); $i++) {
			$move = $play->getmReversi()->getHistory($i);
			$moves[] = array($move->getColor(), $move->getPoint()->gety(), $move->getPoint()->getx());
		}
		return $moves;
	}

	private function text($moves)
	{
		return implode(' ', array_map(function($move){ return $move[0] . substr('abcdefghijklmnop', $move[2], 1) . ($move[1] + 1); }, $moves));
	}

	private function rows($play)
	{
		$size = $play->getmSetting()->getmMasuCnt();
		$rows = array();
		for ($y = 0; $y < $size; $y++) {
			$rows[$y] = '';
			for ($x = 0; $x < $size; $x++) $rows[$y] .= $play->getmReversi()->getMasuSts($y, $x);
		}
		return $rows;
	}

	private function state($play)
	{
		$board = $play->getmReversi();
		$size = $play->getmSetting()->getmMasuCnt();
		$legal = array();
		foreach (array(1, 2, 3, 4) as $color) {
			$legal[] = array($board->getBetCnt($color), $board->getPointCnt($color));
			for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++) $legal[] = $board->getMasuStsEna($color, $y, $x) . ':' . $board->getMasuStsCnt($color, $y, $x);
		}
		return array('rows' => $this->rows($play), 'legal' => $legal, 'moves' => $this->history($play), 'color' => $play->getmCurColor(), 'end' => $play->getmGameEndSts(), 'lock' => $play->getmPlayLock());
	}

	private function boardOf($stones)
	{
		$board = new Reversi(20, 20);
		$board->setMasuCnt(8);
		foreach ($stones as $y => $row) foreach ($row as $x => $stone) $board->setMasuStsForcibly($stone, $y, $x);
		return $board;
	}

	private function edge($line, $y, $x, $down)
	{
		$stones = array_fill(0, 8, array_fill(0, 8, 0));
		for ($i = 0; $i < 8; $i++) {
			if ($down) $stones[$i][0] = (int)$line[$i];
			else $stones[0][$i] = (int)$line[$i];
		}
		return $this->boardOf($stones)->checkEdge(1, $y, $x);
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

?>
