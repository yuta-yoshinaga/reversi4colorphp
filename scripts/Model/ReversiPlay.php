<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiPlay.php
///	@brief			リバーシプレイクラス実装ファイル
///	@author			Yuta Yoshinaga
///	@date			2018.03.02
///	$Version:		$
///	$Revision:		$
///
/// Copyright (c) 2018 Yuta Yoshinaga. All Rights reserved.
///
/// - 本ソフトウェアの一部又は全てを無断で複写複製（コピー）することは、
///   著作権侵害にあたりますので、これを禁止します。
/// - 本製品の使用に起因する侵害または特許権その他権利の侵害に関しては
///   当社は一切その責任を負いません。
///
////////////////////////////////////////////////////////////////////////////////

require_once("Reversi.php");
require_once("Delegate.php");
require_once("ReversiSetting.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		ReversiPlay
///	@brief		リバーシプレイクラス
///
////////////////////////////////////////////////////////////////////////////////
class ReversiPlay
{
	// #region メンバ変数
	private $_mReversi;										//!< リバーシクラス
	private $_mSetting;										//!< リバーシ設定クラス
	private $_mCurColor;									//!< 現在の色
	private $_mCpu;											//!< CPU用ワーク
	private $_mEdge;										//!< CPU用角マスワーク
	private $_mPassEnaB;									//!< 黒のパス有効フラグ
	private $_mPassEnaW;									//!< 白のパス有効フラグ
	private $_mPassEnaL;									//!< 青のパス有効フラグ
	private $_mPassEnaR;									//!< 赤のパス有効フラグ
	private $_mGameEndSts;									//!< ゲーム終了ステータス
	private $_mPlayLock;									//!< プレイロック
	private $_mUndone = 0;									//!< 待った使用フラグ
	private $_viewMsgDlg;									//!< メッセージコールバック
	private $_drawSingle;									//!< 描画コールバック
	private $_curColMsg;									//!< 現在の色メッセージコールバック
	private $_curStsMsg;									//!< 現在のステータスメッセージコールバック
	private $_wait;											//!< ウェイトコールバック
	private $_lastMove;										//!< 最後の着手コールバック
	private $_gameResult;									//!< 対局結果コールバック
	private $_moves;										//!< 棋譜コールバック
	// #endregion

	// #region プロパティ
	/// @brief リバーシクラスを返す
	public function getmReversi(){ return $this->_mReversi; }
	/// @brief リバーシクラスを設定する
	public function setmReversi($_mReversi){ $this->_mReversi = $_mReversi; }

	/// @brief リバーシ設定クラスを返す
	public function getmSetting(){ return $this->_mSetting; }
	/// @brief リバーシ設定クラスを設定する
	public function setmSetting($_mSetting){ $this->_mSetting = $_mSetting; }

	/// @brief 現在の色を返す
	public function getmCurColor(){ return $this->_mCurColor; }
	/// @brief 現在の色を設定する
	public function setmCurColor($_mCurColor){ $this->_mCurColor = $_mCurColor; }

	/// @brief CPU用ワークを返す
	public function getmCpu(){ return $this->_mCpu; }
	/// @brief CPU用ワークを設定する
	public function setmCpu($_mCpu){ $this->_mCpu = $_mCpu; }

	/// @brief CPU用角マスワークを返す
	public function getmEdge(){ return $this->_mEdge; }
	/// @brief CPU用角マスワークを設定する
	public function setmEdge($_mEdge){ $this->_mEdge = $_mEdge; }

	/// @brief 黒のパス有効フラグを返す
	public function getmPassEnaB(){ return $this->_mPassEnaB; }
	/// @brief 黒のパス有効フラグを設定する
	public function setmPassEnaB($_mPassEnaB){ $this->_mPassEnaB = $_mPassEnaB; }

	/// @brief 白のパス有効フラグを返す
	public function getmPassEnaW(){ return $this->_mPassEnaW; }
	/// @brief 白のパス有効フラグを設定する
	public function setmPassEnaW($_mPassEnaW){ $this->_mPassEnaW = $_mPassEnaW; }

	/// @brief 青のパス有効フラグを返す
	public function getmPassEnaL(){ return $this->_mPassEnaL; }
	/// @brief 青のパス有効フラグを設定する
	public function setmPassEnaL($_mPassEnaL){ $this->_mPassEnaL = $_mPassEnaL; }

	/// @brief 赤のパス有効フラグを返す
	public function getmPassEnaR(){ return $this->_mPassEnaR; }
	/// @brief 赤のパス有効フラグを設定する
	public function setmPassEnaR($_mPassEnaR){ $this->_mPassEnaR = $_mPassEnaR; }

	/// @brief ゲーム終了ステータスを返す
	public function getmGameEndSts(){ return $this->_mGameEndSts; }
	/// @brief ゲーム終了ステータスを設定する
	public function setmGameEndSts($_mGameEndSts){ $this->_mGameEndSts = $_mGameEndSts; }

	/// @brief プレイロックを返す
	public function getmPlayLock(){ return $this->_mPlayLock; }
	/// @brief プレイロックを設定する
	public function setmPlayLock($_mPlayLock){ $this->_mPlayLock = $_mPlayLock; }

	/// @brief 待った使用フラグを返す
	public function getmUndone(){ return $this->_mUndone; }
	/// @brief 待った使用フラグを設定する
	public function setmUndone($_mUndone){ $this->_mUndone = $_mUndone; }

	/// @brief メッセージコールバックを返す
	public function getViewMsgDlg(){ return $this->_viewMsgDlg; }
	/// @brief メッセージコールバックを設定する
	public function setViewMsgDlg($_viewMsgDlg){ $this->_viewMsgDlg = $_viewMsgDlg; }

	/// @brief 描画コールバックを返す
	public function getDrawSingle(){ return $this->_drawSingle; }
	/// @brief 描画コールバックを設定する
	public function setDrawSingle($_drawSingle){ $this->_drawSingle = $_drawSingle; }

	/// @brief 現在の色メッセージコールバックを返す
	public function getCurColMsg(){ return $this->_curColMsg; }
	/// @brief 現在の色メッセージコールバックを設定する
	public function setCurColMsg($_curColMsg){ $this->_curColMsg = $_curColMsg; }

	/// @brief 現在のステータスメッセージコールバックを返す
	public function getCurStsMsg(){ return $this->_curStsMsg; }
	/// @brief 現在のステータスメッセージコールバックを設定する
	public function setCurStsMsg($_curStsMsg){ $this->_curStsMsg = $_curStsMsg; }

	/// @brief ウェイトコールバックを返す
	public function getWait(){ return $this->_wait; }
	/// @brief ウェイトコールバックを設定する
	public function setWait($_wait){ $this->_wait = $_wait; }

	/// @brief 最後の着手コールバックを返す
	public function getLastMove(){ return $this->_lastMove; }
	/// @brief 最後の着手コールバックを設定する
	public function setLastMove($_lastMove){ $this->_lastMove = $_lastMove; }

	/// @brief 対局結果コールバックを返す
	public function getGameResult(){ return $this->_gameResult; }
	/// @brief 対局結果コールバックを設定する
	public function setGameResult($_gameResult){ $this->_gameResult = $_gameResult; }

	/// @brief 棋譜コールバックを返す
	public function getMoves(){ return $this->_moves; }
	/// @brief 棋譜コールバックを設定する
	public function setMoves($_moves){ $this->_moves = $_moves; }
	// #endregion

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			コンストラクタ
	///	@fn				__construct()
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __construct()
	{
		$this->_mCurColor		= 0;
		$this->_mPassEnaB		= 0;
		$this->_mPassEnaW		= 0;
		$this->_mPassEnaL		= 0;
		$this->_mPassEnaR		= 0;
		$this->_mGameEndSts		= 0;
		$this->_mPlayLock		= 0;
		$this->_mUndone			= 0;

		$this->_viewMsgDlg		= new Delegate();
		$callback1				= function($title , $msg){};
		$this->_viewMsgDlg->add($callback1);

		$this->_drawSingle		= new Delegate();
		$callback2				= function($y, $x, $sts, $bk, $text){};
		$this->_drawSingle->add($callback2);

		$this->_curColMsg		= new Delegate();
		$callback3				= function($text){};
		$this->_curColMsg->add($callback3);

		$this->_curStsMsg		= new Delegate();
		$callback4				= function($text){};
		$this->_curStsMsg->add($callback4);

		$this->_wait			= new Delegate();
		$callback5				= function($time){};
		$this->_wait->add($callback5);

		$this->_lastMove		= new Delegate();
		$callback6				= function($y, $x){};
		$this->_lastMove->add($callback6);

		$this->_gameResult		= new Delegate();
		$callback7				= function($winner, $player, $level){};
		$this->_gameResult->add($callback7);

		$this->_moves			= new Delegate();
		$callback8				= function($text, $canUndo){};
		$this->_moves->add($callback8);

		$this->_mReversi		= new Reversi(ReversiConst::$DEF_MASU_CNT_MAX_VAL, ReversiConst::$DEF_MASU_CNT_MAX_VAL);
		$this->_mSetting		= new ReversiSetting();
		$this->_mCpu			= array();
		$this->_mEdge			= array();
		for ($i = 0; $i < (ReversiConst::$DEF_MASU_CNT_MAX_VAL * ReversiConst::$DEF_MASU_CNT_MAX_VAL); $i++) {
			$this->_mCpu[$i]	= new ReversiPoint();
			$this->_mEdge[$i]	= new ReversiPoint();
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			デストラクタ
	///	@fn				__destruct()
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __destruct()
	{
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			シリアライズ
	///	@fn				__sleep()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __sleep()
	{
		return array(
			'_mReversi'
			,'_mSetting'
			,'_mCurColor'
			,'_mCpu'
			,'_mEdge'
			,'_mPassEnaB'
			,'_mPassEnaW'
			,'_mPassEnaL'
			,'_mPassEnaR'
			,'_mGameEndSts'
			,'_mPlayLock'
			,'_mUndone'
		);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リバーシプレイ
	///	@fn				reversiPlay($y, $x)
	///	@param[in]		$y			$y座標
	///	@param[in]		$x			$x座標
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlay($y, $x)
	{
		$update = 0;
		$cpuEna = 0;
		$tmpCol = $this->_mCurColor;
		$pass = 0;

		if($this->_mPlayLock == 1){
			$this->sendMoves();
			return;
		}
		$this->_mPlayLock = 1;
		if ($this->_mReversi->getColorEna($this->_mCurColor) == 0) {
			if ($this->_mReversi->setMasuSts($this->_mCurColor, $y, $x) == 0) {
				if ($this->_mSetting->getmType() == ReversiConst::$DEF_TYPE_HARD) $this->_mReversi->AnalysisReversi($this->_mPassEnaB, $this->_mPassEnaW, $this->_mPassEnaL, $this->_mPassEnaR);
				if ($this->_mSetting->getmAssist() == ReversiConst::$DEF_ASSIST_ON) {
					// *** メッセージ送信 *** //
					$this->execMessage(ReversiConst::$LC_MSG_ERASE_INFO_ALL, NULL);
				}
				$this->sendDrawMsg($y, $x);													// 描画
				$this->sendLastMove();
				$this->drawUpdate(ReversiConst::$DEF_ASSIST_OFF);							// その他コマ描画
				if ($this->_mReversi->getGameEndSts() == 0) {
					for(;;){
						$tmpCol = $this->getNextCol($tmpCol);
						if($this->_mReversi->getColorEna($tmpCol) == 0){
							if($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE){// CPU対戦
								if($tmpCol != $this->_mCurColor) $cpuEna = 1;
							}else{															// 四人対戦
								$this->_mCurColor = $tmpCol;
								$this->drawUpdate($this->_mSetting->getmAssist());			// 次のプレイヤーコマ描画
							}
							break;
						}else{
							// *** パスメッセージ *** //
							if($this->_mReversi->getBetCnt($tmpCol) != 0) $this->reversiPlayPass($tmpCol);
							$pass = 1;
						}
					}
				} else {
					// *** ゲーム終了メッセージ *** //
					$this->reversiPlayEnd();
				}
				$update = 1;
			} else {
				// *** エラーメッセージ *** //
				$this->ViewMsgDlgLocal("エラー", "そのマスには置けません。");
			}
		} else {
			if ($this->_mReversi->getGameEndSts() == 0) {
				for(;;){
					$tmpCol = $this->getNextCol($tmpCol);
					if($this->_mReversi->getColorEna($tmpCol) == 0){
						if($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE){	// CPU対戦
							if($tmpCol != $this->_mCurColor) $cpuEna = 1;
						}else{																// 四人対戦
							$this->_mCurColor = $tmpCol;
							$this->drawUpdate($this->_mSetting->getmAssist());				// 次のプレイヤーコマ描画
						}
						break;
					}else{
						// *** パスメッセージ *** //
						if($this->_mReversi->getBetCnt($tmpCol) != 0) $this->reversiPlayPass($tmpCol);
						$pass = 1;
					}
				}
			} else {
				// *** ゲーム終了メッセージ *** //
				$this->reversiPlayEnd();
			}
		}
		if ($pass == 1 && $cpuEna == 0) {
			if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) {				// CPU対戦
				if ($this->_mSetting->getmAssist() == ReversiConst::$DEF_ASSIST_ON) {
					// *** メッセージ送信 *** //
					$this->execMessage(ReversiConst::$LC_MSG_DRAW_INFO_ALL, NULL);
				}
			}
		}
		if ($update == 1) {
			$waitTime = 0;
			if ($cpuEna == 1) {
				$waitTime = $this->_mSetting->getmPlayCpuInterVal();
			}
			$this->WaitLocal($waitTime);
			$this->reversiPlaySub($cpuEna, $tmpCol);
			$this->_mPlayLock = 0;
		}else{
			$this->_mPlayLock = 0;
		}
		$this->sendMoves();
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リバーシプレイサブ
	///	@fn				reversiPlaySub($cpuEna, $tmpCol)
	///	@param[in]		$cpuEna
	///	@param[in]		$tmpCol
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlaySub($cpuEna, $tmpCol)
	{
		$ret;
		for (; ;) {
			$ret = $this->reversiPlayCpu($tmpCol, $cpuEna);
			$cpuEna = 0;
			if ($ret == 1) {
				if ($this->_mReversi->getGameEndSts() == 0) {
					for(;;){
						$tmpCol = $this->getNextCol($tmpCol);
						if($this->_mReversi->getColorEna($tmpCol) != 0){
							// *** パスメッセージ *** //
							if($this->_mReversi->getBetCnt($tmpCol) != 0) $this->reversiPlayPass($tmpCol);
						}else{
							if($tmpCol == $this->_mCurColor){
								if($this->_mSetting->getmAssist() == ReversiConst::$DEF_ASSIST_ON){
									$this->execMessage(ReversiConst::$LC_MSG_DRAW_INFO_ALL, NULL);
								}
							}else{
								$cpuEna = 1;
							}
							break;
						}
					}
				} else {
					// *** ゲーム終了メッセージ *** //
					$this->reversiPlayEnd();
				}
			}
			if ($cpuEna == 0) break;
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リバーシプレイ終了
	///	@fn				reversiPlayEnd()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlayEnd()
	{
		if ($this->_mGameEndSts == 0) {
			$this->_mGameEndSts = 1;
			$waitTime = $this->gameEndAnimExec();					// 終了アニメ実行
			$this->_mPlayLock = 1;
			$this->WaitLocal($waitTime);
			$this->sendResult();

			if ($this->_mSetting->getmEndAnim() == ReversiConst::$DEF_END_ANIM_ON) {
				// *** メッセージ送信 *** //
				$this->execMessage(ReversiConst::$LC_MSG_CUR_COL, NULL);
				// *** メッセージ送信 *** //
				$this->execMessage(ReversiConst::$LC_MSG_CUR_STS, NULL);
			}
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			最後の着手を通知
	///	@fn				sendLastMove()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	public function sendLastMove()
	{
		$y = -1;
		$x = -1;
		$count = $this->_mReversi->getHistoryCnt();
		if ($count > 0 && !($this->_mGameEndSts != 0 && $this->_mSetting->getmEndAnim() == ReversiConst::$DEF_END_ANIM_ON)) {
			$point = $this->_mReversi->getHistory($count - 1)->getPoint();
			$y = $point->gety();
			$x = $point->getx();
		}
		if ($this->_lastMove != NULL) {
			$callback = $this->_lastMove;
			$callback($y, $x);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			対局結果を通知
	///	@fn				sendResult()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	public function sendResult()
	{
		$counts = array();
		foreach (array(ReversiConst::$REVERSI_STS_BLACK, ReversiConst::$REVERSI_STS_WHITE, ReversiConst::$REVERSI_STS_BLUE, ReversiConst::$REVERSI_STS_RED) as $color) {
			$counts[$color] = $this->_mReversi->getBetCnt($color);
		}
		$player = $this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE ? $this->_mSetting->getmPlayer() : 0;
		// *** 最多が同数なら引き分け。CPU戦で人間が入っていなければ、人間の負け *** //
		$winners = array_keys($counts, max($counts));
		$winner = $winners[0];
		if (count($winners) > 1 && ($player == 0 || in_array($player, $winners))) $winner = ReversiConst::$REVERSI_STS_NONE;
		if ($winner == ReversiConst::$REVERSI_STS_NONE) $text = "引き分けです。";
		else if ($player == 0) $text = "プレイヤー" . $winner . "の勝ちです。";
		else $text = $winner == $player ? "あなたの勝ちです。" : "あなたの負けです。";
		$level = $player == 0 ? 0 : $this->_mSetting->getmType();
		if ($this->_mUndone != 0) {
			$player = 0;
			$level = 0;
			if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) $text .= "\n待ったを使ったので、戦績には数えません。";
		}
		if ($this->_gameResult != NULL) {
			$callback = $this->_gameResult;
			$callback($winner, $player, $level);
		}
		$score = array();
		foreach ($counts as $color => $count) $score[] = "プレイヤー" . $color . " = " . $count;
		$this->ViewMsgDlgLocal("ゲーム終了", implode(" ", $score) . "\n" . $text);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			同じ相手・強さ・手番・盤の大きさの未終了対局か確認
	///	@fn				canContinue($setting)
	///	@param[in]		$setting		対局設定
	///	@return			続行可能か
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	public function canContinue(ReversiSetting $setting)
	{
		$current = $this->_mSetting;
		return $this->_mGameEndSts == 0 && $current->getmMode() == $setting->getmMode() && $current->getmType() == $setting->getmType() && $current->getmPlayer() == $setting->getmPlayer() && $current->getmMasuCnt() == $setting->getmMasuCnt();
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			対局設定を変更して対局画面を再描画
	///	@fn				continueWith($setting)
	///	@param[in]		$setting		対局設定
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	public function continueWith(ReversiSetting $setting)
	{
		$this->_mSetting = $setting;
		$this->setIntervals();
		$this->redraw();
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			対局画面を再描画
	///	@fn				redraw()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	public function redraw()
	{
		if ($this->_mGameEndSts == 0) $this->drawUpdateForcibly($this->_mSetting->getmAssist());
		else {
			$this->drawUpdateForcibly(ReversiConst::$DEF_ASSIST_OFF);
			$this->sendResult();
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			待ったで残す手数を取得
	///	@fn				movesToKeep()
	///	@return			残す手数。戻せる手がなければ -1
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	public function movesToKeep()
	{
		if ($this->_mGameEndSts != 0) return -1;
		$count = $this->_mReversi->getHistoryCnt();
		if ($count == 0) return -1;
		if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_TWO) return $count - 1;
		$player = $this->_mSetting->getmPlayer();
		for ($i = $count - 1; $i >= 0; $i--) {
			if ($this->_mReversi->getHistory($i)->getColor() == $player) return $i;
		}
		return -1;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			手順から対局を復元
	///	@fn				fromMoves($setting, $moves, $undone)
	///	@param[in]		$setting		対局設定
	///	@param[in]		$moves		座標 [y, x] の配列
	///	@param[in]		$undone		待った使用フラグ
	///	@return			対局。手順が正しくなければ NULL
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	public static function fromMoves(ReversiSetting $setting, $moves, $undone)
	{
		if ($undone !== 0 && $undone !== 1) return NULL;
		$play = new ReversiPlay();
		$play->_mSetting = $setting;
		$play->setIntervals();
		$play->_mReversi->setMasuCnt($setting->getmMasuCnt());
		$play->_mReversi->reset();
		$play->_mGameEndSts = 0;
		$play->_mPlayLock = 0;
		$color = $play->replay($moves);
		if ($color == 0 || $play->_mReversi->getGameEndSts() != 0 || $play->_mReversi->getColorEna($color) != 0) return NULL;
		if ($setting->getmMode() == ReversiConst::$DEF_MODE_ONE && $color != $setting->getmPlayer()) return NULL;
		$play->_mCurColor = $color;
		$play->_mUndone = $undone;
		return $play;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			手順を最初から再生
	///	@fn				replay($moves)
	///	@param[in]		$moves		座標 [y, x] の配列
	///	@return			次に打つ色。置けない手があるか、終局したら 0
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	private function replay($moves)
	{
		$this->_mReversi->reset();
		$this->_mPassEnaB = 0;
		$this->_mPassEnaW = 0;
		$this->_mPassEnaL = 0;
		$this->_mPassEnaR = 0;
		$color = ReversiConst::$REVERSI_STS_BLACK;
		foreach ($moves as $move) {
			$color = $this->skipPasses($color);
			if ($color == 0 || $this->_mReversi->setMasuSts($color, $move[0], $move[1]) != 0) return 0;
			$color = $this->getNextCol($color);
		}
		return $this->skipPasses($color);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			置けない色を飛ばす
	///	@fn				skipPasses($color)
	///	@param[in]		$color		手番の色
	///	@return			その色から順に見て最初に置ける色。どの色も置けなければ 0
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	private function skipPasses($color)
	{
		if ($this->_mReversi->getGameEndSts() != 0) return 0;
		while ($this->_mReversi->getColorEna($color) != 0) $color = $this->getNextCol($color);
		return $color;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			速さから描画と CPU の間隔を設定
	///	@fn				setIntervals()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	private function setIntervals()
	{
		if ($this->_mSetting->getmGameSpd() == ReversiConst::$DEF_GAME_SPD_FAST) {
			$this->_mSetting->setmPlayDrawInterVal(ReversiConst::$DEF_GAME_SPD_FAST_VAL);
			$this->_mSetting->setmPlayCpuInterVal(ReversiConst::$DEF_GAME_SPD_FAST_VAL2);
			$limit = ReversiConst::$DEF_GAME_SPD_FAST_END;
		} else if ($this->_mSetting->getmGameSpd() == ReversiConst::$DEF_GAME_SPD_MID) {
			$this->_mSetting->setmPlayDrawInterVal(ReversiConst::$DEF_GAME_SPD_MID_VAL);
			$this->_mSetting->setmPlayCpuInterVal(ReversiConst::$DEF_GAME_SPD_MID_VAL2);
			$limit = ReversiConst::$DEF_GAME_SPD_MID_END;
		} else {
			$this->_mSetting->setmPlayDrawInterVal(ReversiConst::$DEF_GAME_SPD_SLOW_VAL);
			$this->_mSetting->setmPlayCpuInterVal(ReversiConst::$DEF_GAME_SPD_SLOW_VAL2);
			$limit = ReversiConst::$DEF_GAME_SPD_SLOW_END;
		}
		$size = $this->_mSetting->getmMasuCnt();
		$this->_mSetting->setmEndDrawInterVal(intdiv($limit, $size * $size));
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			待った。CPU 戦では、人間の最後の手とそれへの応手を戻す
	///	@fn				undo()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	public function undo()
	{
		$keep = $this->movesToKeep();
		if ($keep >= 0) {
			$moves = array();
			for ($i = 0; $i < $keep; $i++) {
				$point = $this->_mReversi->getHistory($i)->getPoint();
				$moves[] = array($point->gety(), $point->getx());
			}
			$color = $this->replay($moves);
			if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) $color = $this->_mSetting->getmPlayer();
			$this->_mCurColor = $color;
			$this->_mUndone = 1;
		}
		$this->redraw();
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			手順を通知
	///	@fn				sendMoves()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.30
	///
	////////////////////////////////////////////////////////////////////////////////
	public function sendMoves()
	{
		$text = array();
		for ($i = 0; $i < $this->_mReversi->getHistoryCnt(); $i++) {
			$history = $this->_mReversi->getHistory($i);
			$point = $history->getPoint();
			$text[] = $history->getColor() . chr(ord('a') + $point->getx()) . ($point->gety() + 1);
		}
		if ($this->_moves != NULL) {
			$callback = $this->_moves;
			$callback(implode(' ', $text), $this->movesToKeep() >= 0);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リバーシプレイパス
	///	@fn				reversiPlayPass($color)
	///	@param[in]		$color		パス色
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlayPass($color)
	{
		// *** パスメッセージ *** //
//		if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) {
//			if ($color == $this->_mCurColor) $this->ViewMsgDlgLocal("", "あなたはパスです。");
//			else $this->ViewMsgDlgLocal("", "CPUはパスです。");
//		} else {
//			if ($color == ReversiConst::$REVERSI_STS_BLACK) $this->ViewMsgDlgLocal("", "プレイヤー1はパスです。");
//			else $this->ViewMsgDlgLocal("", "プレイヤー2はパスです。");
//		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リバーシプレイコンピューター
	///	@fn				reversiPlayCpu($color, $cpuEna)
	///	@param[in]		$color		CPU色
	///	@param[in]		$cpuEna		CPU有効フラグ
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlayCpu($color, $cpuEna)
	{
		$update = 0;
		$setY;
		$setX;
		$othColor = array();

		for (; ;) {
			if ($cpuEna == 1) {
				$cpuEna = 0;
				// *** CPU対戦 *** //
				$pCnt = $this->_mReversi->getPointCnt($color);
				$pInfo = $this->_mReversi->getPoint($color, rand(0,$pCnt - 1));
				if ($pInfo != NULL) {
					$setY = $pInfo->gety();
					$setX = $pInfo->getx();
					if ($this->_mSetting->getmType() != ReversiConst::$DEF_TYPE_EASY) {	// 強いコンピューター
						$cpuflg0 = 0;
						$cpuflg1 = 0;
						$cpuflg2 = 0;
						$cpuflg3 = 0;
						$mem = -1;
						$mem2 = -1;
						$mem3 = -1;
						$mem4 = -1;
						$rcnt1 = 0;
						$rcnt2 = 0;
						$kadocnt = 0;
						$loop = $this->_mSetting->getmMasuCnt() * $this->_mSetting->getmMasuCnt();
						$pCnt = 0;
						$passCnt = 0;
						$othBet = 0;
						$ownBet = 0;
						$endZone = 0;
						if($color == ReversiConst::$REVERSI_STS_BLACK){
							$othColor[0] = ReversiConst::$REVERSI_STS_WHITE;
							$othColor[1] = ReversiConst::$REVERSI_STS_BLUE;
							$othColor[2] = ReversiConst::$REVERSI_STS_RED;
						}else if($color == ReversiConst::$REVERSI_STS_WHITE){
							$othColor[0] = ReversiConst::$REVERSI_STS_BLACK;
							$othColor[1] = ReversiConst::$REVERSI_STS_BLUE;
							$othColor[2] = ReversiConst::$REVERSI_STS_RED;
						}else if($color == ReversiConst::$REVERSI_STS_BLUE){
							$othColor[0] = ReversiConst::$REVERSI_STS_BLACK;
							$othColor[1] = ReversiConst::$REVERSI_STS_WHITE;
							$othColor[2] = ReversiConst::$REVERSI_STS_RED;
						}else{
							$othColor[0] = ReversiConst::$REVERSI_STS_BLACK;
							$othColor[1] = ReversiConst::$REVERSI_STS_WHITE;
							$othColor[2] = ReversiConst::$REVERSI_STS_BLUE;
						}
						$othBet = 0;
						for($i=0;$i<3;$i++){
							$othBet += $this->_mReversi->getBetCnt($othColor[$i]);	// 対戦相手のコマ数
						}
						$ownBet = $this->_mReversi->getBetCnt($color);				// 自分のコマ数
						$endZone = 0;
						if (($loop - ($othBet + $ownBet)) <= 16) $endZone = 1;		// ゲーム終盤フラグON
						for ($i = 0; $i < $loop; $i++) {
							$this->_mCpu[$i]->setx(0);
							$this->_mCpu[$i]->sety(0);
							$this->_mEdge[$i]->setx(0);
							$this->_mEdge[$i]->sety(0);
						}

						for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
							for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
								if ($this->_mReversi->getMasuStsEna($color, $i, $j) != 0) {
									// *** 角の一つ手前なら別のとこに格納 *** //
									if ($this->_mReversi->getEdgeSideOne($i, $j) == 0) {
										$this->_mEdge[$kadocnt]->setx($j);
										$this->_mEdge[$kadocnt]->sety($i);
										$kadocnt++;
									} else {
										$this->_mCpu[$rcnt1]->setx($j);
										$this->_mCpu[$rcnt1]->sety($i);
										$rcnt1++;
									}
									if ($this->_mSetting->getmType() == ReversiConst::$DEF_TYPE_NOR) {
										// *** 角に置けるなら優先的にとらせるため場所を記憶させる *** //
										if ($this->_mReversi->getEdgeSideZero($i, $j) == 0) {
											$cpuflg1 = 1;
											$rcnt2 = ($rcnt1 - 1);
										}
										// *** 角の二つ手前も優先的にとらせるため場所を記憶させる *** //
										if ($cpuflg1 == 0) {
											if ($this->_mReversi->getEdgeSideTwo($i, $j) == 0) {
												$cpuflg2 = 1;
												$rcnt2 = ($rcnt1 - 1);
											}
										}
										// *** 角の三つ手前も優先的にとらせるため場所を記憶させる *** //
										if ($cpuflg1 == 0 && $cpuflg2 == 0) {
											if ($this->_mReversi->getEdgeSideThree($i, $j) == 0) {
												$cpuflg0 = 1;
												$rcnt2 = ($rcnt1 - 1);
											}
										}
									}
									// *** パーフェクトゲームなら *** //
									if ($this->_mReversi->getMasuStsCnt($color, $i, $j) == $othBet) {
										$setY = $i;
										$setX = $j;
										$pCnt = 1;
									}
									// *** 相手をパスさせるなら *** //
									if ($pCnt == 0) {
										if ($this->_mReversi->getPassEna($color, $i, $j) != 0) {
											$setY = $i;
											$setX = $j;
											$passCnt = 1;
										}
									}
								}
							}
						}

						if ($pCnt == 0 && $passCnt == 0) {
							$badPoint = -1;
							$goodPoint = -1;
							$pointCnt = -1;
							$ownPointCnt = -1;
							$tmpAnz;
							if ($rcnt1 != 0) {
								for ($i = 0; $i < $rcnt1; $i++) {
									if ($this->_mSetting->getmType() == ReversiConst::$DEF_TYPE_HARD) {
										$tmpAnz = $this->_mReversi->getPointAnz($color, $this->_mCpu[$i]->gety(), $this->_mCpu[$i]->getx());
										if ($tmpAnz != NULL) {
											if ($badPoint == -1) {
												$badPoint = $tmpAnz->getBadPoint();
												$goodPoint = $tmpAnz->getGoodPoint();
												$pointCnt = $tmpAnz->getPointCnt();
												$ownPointCnt = $tmpAnz->getOwnPointCnt();
												$mem2 = $i;
												$mem3 = $i;
												$mem4 = $i;
											} else {
												if ($tmpAnz->getBadPoint() < $badPoint) {
													$badPoint = $tmpAnz->getBadPoint();
													$mem2 = $i;
												}
												if ($goodPoint < $tmpAnz->getGoodPoint()) {
													$goodPoint = $tmpAnz->getGoodPoint();
													$mem3 = $i;
												}
												if ($tmpAnz->getPointCnt() < $pointCnt) {
													$pointCnt = $tmpAnz->getPointCnt();
													$ownPointCnt = $tmpAnz->getOwnPointCnt();
													$mem4 = $i;
												} else if ($tmpAnz->getPointCnt() == $pointCnt) {
													if ($ownPointCnt < $tmpAnz->getOwnPointCnt()) {
														$ownPointCnt = $tmpAnz->getOwnPointCnt();
														$mem4 = $i;
													}
												}
											}
										}
									}
									if ($this->_mReversi->getMasuStsEna($color, $this->_mCpu[$i]->gety(), $this->_mCpu[$i]->getx()) == 2) {
										$mem = $i;
									}
								}
								if ($mem2 != -1) {
									if ($endZone != 0) {							// 終盤なら枚数重視
										if ($mem3 != -1) {
											$mem2 = $mem3;
										}
									} else {
										if ($mem4 != -1) {
											$mem2 = $mem4;
										}
									}
									$mem = $mem2;
								}
								if ($mem == -1) $mem = rand(0,$rcnt1 - 1);
							} else if ($kadocnt != 0) {
								for ($i = 0; $i < $kadocnt; $i++) {
									if ($this->_mSetting->getmType() == ReversiConst::$DEF_TYPE_HARD) {
										$tmpAnz = $this->_mReversi->getPointAnz($color, $this->_mEdge[$i]->gety(), $this->_mEdge[$i]->getx());
										if ($tmpAnz != NULL) {
											if ($badPoint == -1) {
												$badPoint = $tmpAnz->getBadPoint();
												$goodPoint = $tmpAnz->getGoodPoint();
												$pointCnt = $tmpAnz->getPointCnt();
												$ownPointCnt = $tmpAnz->getOwnPointCnt();
												$mem2 = $i;
												$mem3 = $i;
												$mem4 = $i;
											} else {
												if ($tmpAnz->getBadPoint() < $badPoint) {
													$badPoint = $tmpAnz->getBadPoint();
													$mem2 = $i;
												}
												if ($goodPoint < $tmpAnz->getGoodPoint()) {
													$goodPoint = $tmpAnz->getGoodPoint();
													$mem3 = $i;
												}
												if ($tmpAnz->getPointCnt() < $pointCnt) {
													$pointCnt = $tmpAnz->getPointCnt();
													$ownPointCnt = $tmpAnz->getOwnPointCnt();
													$mem4 = $i;
												} else if ($tmpAnz->getPointCnt() == $pointCnt) {
													if ($ownPointCnt < $tmpAnz->getOwnPointCnt()) {
														$ownPointCnt = $tmpAnz->getOwnPointCnt();
														$mem4 = $i;
													}
												}
											}
										}
									}
									if ($this->_mReversi->getMasuStsEna($color, $this->_mEdge[$i]->gety(), $this->_mEdge[$i]->getx()) == 2) {
										$mem = $i;
									}
								}
								if ($mem2 != -1) {
									if ($endZone != 0) {							// 終盤なら枚数重視
										if ($mem3 != -1) {
											$mem2 = $mem3;
										}
									} else {
										if ($mem4 != -1) {
											$mem2 = $mem4;
										}
									}
									$mem = $mem2;
								}
								if ($mem == -1) $mem = rand(0,$kadocnt - 1);
								// *** 置いても平気な角があればそこに置く*** //
								for ($i = 0; $i < $kadocnt; $i++) {
									if ($this->_mReversi->checkEdge($color, $this->_mEdge[$i]->gety(), $this->_mEdge[$i]->getx()) != 0) {
										if (($cpuflg0 == 0) && ($cpuflg1 == 0) && ($cpuflg2 == 0)) {
											$cpuflg3 = 1;
											$rcnt2 = $i;
										}
									}
								}
							}
							if (($cpuflg1 == 0) && ($cpuflg2 == 0) && ($cpuflg0 == 0) && ($cpuflg3 == 0)) {
								$rcnt2 = $mem;
							}
							if ($rcnt1 != 0) {
								$setY = $this->_mCpu[$rcnt2]->gety();
								$setX = $this->_mCpu[$rcnt2]->getx();
							} else if ($kadocnt != 0) {
								$setY = $this->_mEdge[$rcnt2]->gety();
								$setX = $this->_mEdge[$rcnt2]->getx();
							}
						}
					}

					if ($this->_mReversi->setMasuSts($color, $setY, $setX) == 0) {
						if ($this->_mSetting->getmType() == ReversiConst::$DEF_TYPE_HARD) $this->_mReversi->AnalysisReversi($this->_mPassEnaB, $this->_mPassEnaW, $this->_mPassEnaL, $this->_mPassEnaR);
						$this->sendDrawMsg($setY, $setX);							// 描画
						$this->sendLastMove();
						$update = 1;
					}
				}
			} else {
				break;
			}
		}
		if ($update == 1) {
			$this->drawUpdate(ReversiConst::$DEF_ASSIST_OFF);
			if ($this->_mSetting->getmAssist() == ReversiConst::$DEF_ASSIST_ON) {
				// *** メッセージ送信 *** //
				$this->execMessage(ReversiConst::$LC_MSG_DRAW_INFO_ALL, NULL);
			}
		}

		return $update;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			マス描画更新
	///	@fn				drawUpdate($assist)
	///	@param[in]		$assist	アシスト設定
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function drawUpdate($assist)
	{
		if ($assist == ReversiConst::$DEF_ASSIST_ON) {
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$this->sendDrawInfoMsg($i, $j);
				}
			}
		}
		$waitTime = $this->_mSetting->getmPlayDrawInterVal();
		for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
			for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
				if($this->_mReversi->getMasuSts($i,$j) != $this->_mReversi->getMasuStsOld($i,$j)){
					$this->WaitLocal($waitTime);
					$this->sendDrawMsg($i, $j);
				}
			}
		}
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_CUR_COL, NULL);
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_CUR_STS, NULL);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			マス描画強制更新
	///	@fn				drawUpdateForcibly($assist)
	///	@param[in]		$assist	アシスト設定
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function drawUpdateForcibly($assist)
	{
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_DRAW_ALL, NULL);
		if ($assist == ReversiConst::$DEF_ASSIST_ON) {
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_DRAW_INFO_ALL, NULL);
		} else {
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_ERASE_INFO_ALL, NULL);
		}
		$this->sendLastMove();
		$this->sendMoves();
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_CUR_COL, NULL);
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_CUR_STS, NULL);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リセット処理
	///	@fn				reset()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reset()
	{
		$this->_mUndone = 0;
		$this->_mPassEnaB = 0;
		$this->_mPassEnaW = 0;
		$this->_mPassEnaL = 0;
		$this->_mPassEnaR = 0;
		$this->setIntervals();

		$this->_mCurColor = $this->_mSetting->getmPlayer();
		if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_TWO) $this->_mCurColor = ReversiConst::$REVERSI_STS_BLACK;

		$this->_mReversi->setMasuCnt($this->_mSetting->getmMasuCnt());									// マスの数設定

		$this->_mReversi->reset();
		if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) {
			if ($this->_mCurColor != ReversiConst::$REVERSI_STS_BLACK) {
				// *** CPU の初手だけで人間の石がなくなり、置けなくなることがある。そのときは選び直す *** //
				do {
					$this->_mReversi->reset();
					$tmpCol = ReversiConst::$REVERSI_STS_BLACK;
					for(;;){
						$pCnt = $this->_mReversi->getPointCnt($tmpCol);
						if($pCnt != 0)	$pInfo = $this->_mReversi->getPoint($tmpCol,rand(0,$pCnt - 1));
						else			$pInfo = NULL;
						if($pInfo != NULL){
							$this->_mReversi->setMasuSts($tmpCol,$pInfo->gety(),$pInfo->getx());
							if($this->_mSetting->getmType() == ReversiConst::$DEF_TYPE_HARD) $this->_mReversi->AnalysisReversi($this->_mPassEnaB,$this->_mPassEnaW,$this->_mPassEnaL,$this->_mPassEnaR);
						}
						$nxCol = $this->getNextCol($tmpCol);
						if($nxCol == $this->_mCurColor){
							break;
						}else{
							$tmpCol = $nxCol;
						}
					}
				} while($this->_mReversi->getColorEna($this->_mCurColor) != 0);
			}
		}

		$this->_mPlayLock = 1;
		$this->_mGameEndSts = 0;

		$this->drawUpdateForcibly($this->_mSetting->getmAssist());

		// *** 終了通知 *** //
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_DRAW_END, NULL);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			次の色取得
	///	@fn				public function getNextCol($color)
	///	@param[in]		$color	現在の色
	///	@return			次の色
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function getNextCol($color)
	{
		$ret = $color;

		if($color == ReversiConst::$REVERSI_STS_BLACK)		$ret = ReversiConst::$REVERSI_STS_WHITE;
		else if($color == ReversiConst::$REVERSI_STS_WHITE)	$ret = ReversiConst::$REVERSI_STS_BLUE;
		else if($color == ReversiConst::$REVERSI_STS_BLUE)	$ret = ReversiConst::$REVERSI_STS_RED;
		else												$ret = ReversiConst::$REVERSI_STS_BLACK;

		return $ret;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			ゲーム終了アニメーション
	///	@fn				gameEndAnimExec()
	///	@return			ウェイト時間
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function gameEndAnimExec()
	{
		$ret = 0;
		if ($this->_mSetting->getmEndAnim() == ReversiConst::$DEF_END_ANIM_ON) {
			$bCnt = $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_BLACK);
			$wCnt = $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_WHITE);
			$lCnt = $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_BLUE);
			$rCnt = $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_RED);

			// *** 色、コマ数表示消去 *** //
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_CUR_COL_ERASE, NULL);
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_CUR_STS_ERASE, NULL);

			$this->WaitLocal($this->_mSetting->getmEndInterVal());
			// *** マス消去 *** //
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$this->_mReversi->setMasuStsForcibly(ReversiConst::$REVERSI_STS_NONE, $i, $j);
				}
			}
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_ERASE_ALL, NULL);
			$this->sendLastMove();

			// *** マス描画 *** //
			$bCnt2 = 0;
			$wCnt2 = 0;
			$lCnt2 = 0;
			$rCnt2 = 0;
			$bEnd = 0;
			$wEnd = 0;
			$lEnd = 0;
			$rEnd = 0;
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					if ($bCnt2 < $bCnt) {
						$bCnt2++;
						$this->_mReversi->setMasuStsForcibly(ReversiConst::$REVERSI_STS_BLACK, $i, $j);
						$this->sendDrawMsg($i, $j);
					} else {
						$bEnd = 1;
					}
					if ($wCnt2 < $wCnt) {
						$wCnt2++;
						$this->_mReversi->setMasuStsForcibly(ReversiConst::$REVERSI_STS_WHITE, ($this->_mSetting->getmMasuCnt() - 1) - $i, ($this->_mSetting->getmMasuCnt() - 1) - $j);
						$this->sendDrawMsg(($this->_mSetting->getmMasuCnt() - 1) - $i, ($this->_mSetting->getmMasuCnt() - 1) - $j);
					} else {
						$wEnd = 1;
					}
					if($bEnd == 1){
						if($lCnt2 < $lCnt){
							$lCnt2++;
							$this->_mReversi->setMasuStsForcibly(ReversiConst::$REVERSI_STS_BLUE,$i,$j);
							$this->sendDrawMsg($i,$j);
						}else{
							$lEnd = 1;
						}
					}
					if($wEnd == 1){
						if($rCnt2 < $rCnt){
							$rCnt2++;
							$this->_mReversi->setMasuStsForcibly(ReversiConst::$REVERSI_STS_RED,($this->_mSetting->getmMasuCnt() - 1) - $i,($this->_mSetting->getmMasuCnt() - 1) - $j);
							$this->sendDrawMsg(($this->_mSetting->getmMasuCnt() - 1) - $i,($this->_mSetting->getmMasuCnt() - 1) - $j);
						}else{
							$rEnd = 1;
						}
					}
					if($bEnd == 1 && $wEnd == 1 && $lEnd == 1 && $rEnd == 1){
						break;
					}else{
						$this->WaitLocal($this->_mSetting->getmEndDrawInterVal());
					}
				}
			}
			$ret = 0;
		}
		return $ret;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			描画メッセージ送信
	///	@fn				sendDrawMsg($y, $x)
	///	@param[in]		$y			Y座標
	///	@param[in]		$x			X座標
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function sendDrawMsg($y, $x)
	{
		$mTmpPoint = new ReversiPoint();
		$mTmpPoint->sety($y);
		$mTmpPoint->setx($x);
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_DRAW, $mTmpPoint);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			情報描画メッセージ送信
	///	@fn				sendDrawInfoMsg($y, $x)
	///	@param[in]		$y			Y座標
	///	@param[in]		$x			X座標
	///	@return			ありません
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function sendDrawInfoMsg($y, $x)
	{
		$mTmpPoint = new ReversiPoint();
		$mTmpPoint->sety($y);
		$mTmpPoint->setx($x);
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_DRAW_INFO, $mTmpPoint);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			メッセージ
	///	@fn				execMessage($what, $obj)
	///	@param[in]		$what
	///	@param[in]		$obj
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function execMessage($what, $obj)
	{
		if ($what == ReversiConst::$LC_MSG_DRAW) {
			// *** マス描画 *** //
			$msgPoint = $obj;
			$dMode = $this->_mReversi->getMasuSts($msgPoint->gety(), $msgPoint->getx());
			$dBack = $this->_mReversi->getMasuStsEna($this->_mCurColor, $msgPoint->gety(), $msgPoint->getx());
			$dCnt = $this->_mReversi->getMasuStsCnt($this->_mCurColor, $msgPoint->gety(), $msgPoint->getx());
			$this->DrawSingleLocal($msgPoint->gety(), $msgPoint->getx(), $dMode, $dBack, $dCnt);
		} else if ($what == ReversiConst::$LC_MSG_ERASE) {
			// *** マス消去 *** //
			$msgPoint = $obj;
			$this->DrawSingleLocal($msgPoint->gety(), $msgPoint->getx(), 0, 0, "0");
		} else if ($what == ReversiConst::$LC_MSG_DRAW_INFO) {
			// *** マス情報描画 *** //
			$msgPoint = $obj;
			$dMode = $this->_mReversi->getMasuSts($msgPoint->gety(), $msgPoint->getx());
			$dBack = $this->_mReversi->getMasuStsEna($this->_mCurColor, $msgPoint->gety(), $msgPoint->getx());
			$dCnt = $this->_mReversi->getMasuStsCnt($this->_mCurColor, $msgPoint->gety(), $msgPoint->getx());
			$this->DrawSingleLocal($msgPoint->gety(), $msgPoint->getx(), $dMode, $dBack, $dCnt);
		} else if ($what == ReversiConst::$LC_MSG_ERASE_INFO) {
			// *** マス情報消去 *** //
			$msgPoint = $obj;
			$dMode = $this->_mReversi->getMasuSts($msgPoint->gety(), $msgPoint->getx());
			$this->DrawSingleLocal($msgPoint->gety(), $msgPoint->getx(), $dMode, 0, "0");
		} else if ($what == ReversiConst::$LC_MSG_DRAW_ALL) {
			// *** 全マス描画 *** //
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$dMode = $this->_mReversi->getMasuSts($i, $j);
					$dBack = $this->_mReversi->getMasuStsEna($this->_mCurColor, $i, $j);
					$dCnt = $this->_mReversi->getMasuStsCnt($this->_mCurColor, $i, $j);
					$this->DrawSingleLocal($i, $j, $dMode, $dBack, $dCnt);
				}
			}
		} else if ($what == ReversiConst::$LC_MSG_ERASE_ALL) {
			// *** 全マス消去 *** //
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$this->DrawSingleLocal($i, $j, 0, 0, "0");
				}
			}
		} else if ($what == ReversiConst::$LC_MSG_DRAW_INFO_ALL) {
			// *** 全マス情報描画 *** //
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$dMode = $this->_mReversi->getMasuSts($i, $j);
					$dBack = $this->_mReversi->getMasuStsEna($this->_mCurColor, $i, $j);
					$dCnt = $this->_mReversi->getMasuStsCnt($this->_mCurColor, $i, $j);
					$this->DrawSingleLocal($i, $j, $dMode, $dBack, $dCnt);
				}
			}
		} else if ($what == ReversiConst::$LC_MSG_ERASE_INFO_ALL) {
			// *** 全マス情報消去 *** //
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$dMode = $this->_mReversi->getMasuSts($i, $j);
					$this->DrawSingleLocal($i, $j, $dMode, 0, "0");
				}
			}
		} else if ($what == ReversiConst::$LC_MSG_DRAW_END) {
			$this->_mPlayLock = 0;
		} else if ($what == ReversiConst::$LC_MSG_CUR_COL) {
			$tmpStr = "";
			if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) {
				if ($this->_mCurColor == ReversiConst::$REVERSI_STS_BLACK)		$tmpStr = "あなたはプレイヤー1です ";
				else if ($this->_mCurColor == ReversiConst::$REVERSI_STS_WHITE)	$tmpStr = "あなたはプレイヤー2です ";
				else if ($this->_mCurColor == ReversiConst::$REVERSI_STS_BLUE)	$tmpStr = "あなたはプレイヤー3です ";
				else															$tmpStr = "あなたはプレイヤー4です ";
			} else {
				if ($this->_mCurColor == ReversiConst::$REVERSI_STS_BLACK)		$tmpStr = "プレイヤー1の番です ";
				else if ($this->_mCurColor == ReversiConst::$REVERSI_STS_WHITE)	$tmpStr = "プレイヤー2の番です ";
				else if ($this->_mCurColor == ReversiConst::$REVERSI_STS_BLUE)	$tmpStr = "プレイヤー3の番です ";
				else															$tmpStr = "プレイヤー4の番です ";
			}
			$this->CurColMsgLocal($tmpStr);
		} else if ($what == ReversiConst::$LC_MSG_CUR_COL_ERASE) {
			$this->CurColMsgLocal("");
		} else if ($what == ReversiConst::$LC_MSG_CUR_STS) {
			$tmpStr = "プレイヤー1 = " . $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_BLACK) . " プレイヤー2 = " . $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_WHITE) . " プレイヤー3 = " . $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_BLUE) . " プレイヤー4 = " . $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_RED);
			$this->CurStsMsgLocal($tmpStr);
		} else if ($what == ReversiConst::$LC_MSG_CUR_STS_ERASE) {
			$this->CurStsMsgLocal("");
		} else if ($what == ReversiConst::$LC_MSG_MSG_DLG) {
		} else if ($what == ReversiConst::$LC_MSG_DRAW_ALL_RESET) {
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			メッセージダイアログ
	///	@fn				ViewMsgDlgLocal($title , $msg)
	///	@param[in]		$title	タイトル
	///	@param[in]		$msg	メッセージ
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function ViewMsgDlgLocal($title , $msg)
	{
		if($this->_viewMsgDlg != NULL){
			$callback = $this->_viewMsgDlg;
			$callback($title, $msg);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			1マス描画
	///	@fn				DrawSingleLocal($y, $x, $sts, $bk, $text)
	///	@param[in]		$y		Y座標
	///	@param[in]		$x		X座標
	///	@param[in]		$sts	ステータス
	///	@param[in]		$bk		背景
	///	@param[in]		$text	テキスト
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function DrawSingleLocal($y, $x, $sts, $bk, $text)
	{
		if($this->_drawSingle != NULL){
			$callback = $this->_drawSingle;
			$callback($y, $x, $sts, $bk, $text);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			現在の色メッセージ
	///	@fn				CurColMsgLocal($text)
	///	@param[in]		$text	テキスト
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function CurColMsgLocal($text)
	{
		if($this->_curColMsg != NULL){
			$callback = $this->_curColMsg;
			$callback($text);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			現在のステータスメッセージ
	///	@fn				CurStsMsgLocal($text)
	///	@param[in]		$text	テキスト
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function CurStsMsgLocal($text)
	{
		if($this->_curStsMsg != NULL){
			$callback = $this->_curStsMsg;
			$callback($text);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			ウェイト
	///	@fn				WaitLocal($time)
	///	@param[in]		$time	ウェイト時間(msec)
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function WaitLocal($time)
	{
		if($this->_wait != NULL){
			$callback = $this->_wait;
			$callback($time);
		}
	}
}

?>
