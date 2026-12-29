<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestWholeGame.php
///	@brief			対局全体のテストドライバー
///	@author			Yuta Yoshinaga
///	@date			2026.12.30
///
/// Copyright (c) 2026 Yuta Yoshinaga. All Rights reserved.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Model/ReversiPlay.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		TestWholeGame
///	@brief		対局を最初から最後まで進めるテストドライバー
///
////////////////////////////////////////////////////////////////////////////////
class TestWholeGame
{
	private $_draws = array();													//!< 描画通知の記録

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			対局の生成
	///	@fn				newPlay($mode, $type, $player, $size, $assist)
	///	@param[in]		$mode		対戦モード
	///	@param[in]		$type		CPUの強さ
	///	@param[in]		$player		プレイヤーの色
	///	@param[in]		$size		マスの数
	///	@param[in]		$assist		アシスト
	///	@return			開始直後の対局
	///
	////////////////////////////////////////////////////////////////////////////////
	private function newPlay($mode, $type, $player, $size, $assist)
	{
		$play = new ReversiPlay();
		foreach(array('setViewMsgDlg','setCurColMsg','setCurStsMsg','setWait') as $setter){
			$delegate = new Delegate();
			$delegate->add(function(){});
			$play->$setter($delegate);
		}
		$delegate = new Delegate();
		$delegate->add(function($y, $x, $sts, $bk, $text){ $this->_draws[] = $y. ",". $x; });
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

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			置けるマスの一覧
	///	@fn				legalMoves($play, $size)
	///	@param[in]		$play		対局
	///	@param[in]		$size		マスの数
	///	@return			座標の配列
	///
	////////////////////////////////////////////////////////////////////////////////
	private function legalMoves($play, $size)
	{
		$moves = array();
		for($y = 0;$y < $size;$y++){
			for($x = 0;$x < $size;$x++){
				if($play->getmReversi()->getMasuStsEna($play->getmCurColor(), $y, $x) != 0) $moves[] = array($y, $x);
			}
		}
		return $moves;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			終局まで進める
	///	@fn				playOut($mode, $type, $player, $size, $seed)
	///	@param[in]		$mode		対戦モード
	///	@param[in]		$type		CPUの強さ
	///	@param[in]		$player		プレイヤーの色
	///	@param[in]		$size		マスの数
	///	@param[in]		$seed		乱数の種
	///	@return			終局したら空文字、しなければ理由
	///
	////////////////////////////////////////////////////////////////////////////////
	private function playOut($mode, $type, $player, $size, $seed)
	{
		srand($seed);
		$this->_draws = array();
		$play = $this->newPlay($mode, $type, $player, $size, ReversiConst::$DEF_ASSIST_OFF);
		for($turn = 0;$turn < $size * $size;$turn++){
			if($play->getmGameEndSts() == 1) return "";
			$moves = $this->legalMoves($play, $size);
			if(count($moves) == 0) return "turn ". $turn. ": the player has no move but the game goes on";
			$move = $moves[rand(0, count($moves) - 1)];
			$play->reversiPlay($move[0], $move[1]);
		}
		return ($play->getmGameEndSts() == 1) ? "" : "the game does not end";
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			結果の出力
	///	@fn				report($name, $problem)
	///	@param[in]		$name		テスト名
	///	@param[in]		$problem	問題がなければ空文字
	///	@return			成功なら1、失敗なら0
	///
	////////////////////////////////////////////////////////////////////////////////
	private function report($name, $problem)
	{
		if($problem === ""){
			echo " - [OK] ". $name. " SUCCESS\n";
			return 1;
		}
		echo " - [Error] ". $name. " ". $problem. " FAILUR\n";
		return 0;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			テスト実行
	///	@fn				test_run()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	public function test_run()
	{
		$curCnt = 0;
		$allCnt = 0;
		echo "[TestWholeGame] Start\n";
		echo "**************************\n";

		// 名前, モード, 強さ, プレイヤー, マスの数, 対局数
		$cases = array(
			array("easy CPU 8x8", 0, 0, 1, 8, 20),
			array("normal CPU 8x8", 0, 1, 1, 8, 20),
			array("normal CPU 8x8 as player 2", 0, 1, 2, 8, 10),
			array("normal CPU 8x8 as player 3", 0, 1, 3, 8, 10),
			array("normal CPU 8x8 as player 4", 0, 1, 4, 8, 10),
			array("normal CPU 16x16", 0, 1, 1, 16, 2),
			array("four players 8x8", 1, 1, 1, 8, 20),
		);
		foreach($cases as $case){
			$allCnt++;
			$problem = "";
			for($seed = 0;$seed < $case[5] && $problem === "";$seed++){
				try{
					$problem = $this->playOut($case[1], $case[2], $case[3], $case[4], $seed);
				}catch(\Throwable $e){
					$problem = basename($e->getFile()). ":". $e->getLine(). " ". $e->getMessage();
				}
				if($problem !== "") $problem = "seed ". $seed. " ". $problem;
			}
			$curCnt += $this->report($case[0]. " games reach the end", $problem);
		}

		// 人間がプレイヤー2なら、CPUのプレイヤー1が必ず先に打つ。
		$allCnt++;
		$problem = "";
		for($seed = 0;$seed < 100;$seed++){
			srand($seed);
			$play = $this->newPlay(0, 0, 2, 8, 0);
			if($play->getmReversi()->getHistoryCnt() != 1) $problem = "seed ". $seed. " player 1 did not open";
		}
		$curCnt += $this->report("player 1 opens before player 2", $problem);

		// アシストの印は、着手の描画より前に全マスから消える。
		foreach(array(array("assist on", 1, true), array("assist off", 0, false)) as $case){
			$allCnt++;
			$problem = "";
			$play = $this->newPlay(1, 1, 1, 8, $case[1]);
			$this->_draws = array();
			$play->reversiPlay(1, 3);
			$erased = count(array_unique(array_slice($this->_draws, 0, 64))) == 64;
			if($erased !== $case[2]) $problem = "marks erased: ". json_encode($erased);
			$curCnt += $this->report($case[0]. ": marks are erased before a move only when shown", $problem);
		}

		echo "[TestWholeGame] End ". $curCnt. " / ". $allCnt. (($curCnt == $allCnt) ? " SUCCESS" : " FAILUR"). "\n";
		echo "**************************\n";
	}
}

?>
