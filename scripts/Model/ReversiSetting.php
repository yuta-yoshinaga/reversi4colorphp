<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiSetting.php
///	@brief			アプリ設定クラス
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

require_once("ReversiConst.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		ReversiSetting
///	@brief		アプリ設定クラス
///
////////////////////////////////////////////////////////////////////////////////
class ReversiSetting
{
	// #region メンバ変数
	private $_mMode;															//!< 現在のモード
	private $_mType;															//!< 現在のタイプ
	private $_mPlayer;															//!< プレイヤーの色
	private $_mAssist;															//!< アシスト
	private $_mGameSpd;															//!< ゲームスピード
	private $_mEndAnim;															//!< ゲーム終了アニメーション
	private $_mMasuCntMenu;														//!< マスの数
	private $_mMasuCnt;															//!< マスの数
	private $_mPlayCpuInterVal;													//!< CPU対戦時のインターバル(msec)
	private $_mPlayDrawInterVal;												//!< 描画のインターバル(msec)
	private $_mEndDrawInterVal;													//!< 終了アニメーション描画のインターバル(msec)
	private $_mEndInterVal;														//!< 終了アニメーションのインターバル(msec)
	private $_mTheme;															//!< テーマ
	private $_mPlayerColor1;													//!< プレイヤー1の色
	private $_mPlayerColor2;													//!< プレイヤー2の色
	private $_mPlayerColor3;													//!< プレイヤー3の色
	private $_mPlayerColor4;													//!< プレイヤー4の色
	private $_mBackGroundColor;													//!< 背景の色
	private $_mBorderColor;														//!< 枠線の色
	// #endregion

	// #region プロパティ
	/// @brief 現在のモードを返す
	public function getmMode(){ return $this->_mMode; }
	/// @brief 現在のモードを設定する
	public function setmMode($_mMode){ $this->_mMode = $_mMode; }

	/// @brief 現在のタイプを返す
	public function getmType(){ return $this->_mType; }
	/// @brief 現在のタイプを設定する
	public function setmType($_mType){ $this->_mType = $_mType; }

	/// @brief プレイヤーの色を返す
	public function getmPlayer(){ return $this->_mPlayer; }
	/// @brief プレイヤーの色を設定する
	public function setmPlayer($_mPlayer){ $this->_mPlayer = $_mPlayer; }

	/// @brief アシストを返す
	public function getmAssist(){ return $this->_mAssist; }
	/// @brief アシストを設定する
	public function setmAssist($_mAssist){ $this->_mAssist = $_mAssist; }

	/// @brief ゲームスピードを返す
	public function getmGameSpd(){ return $this->_mGameSpd; }
	/// @brief ゲームスピードを設定する
	public function setmGameSpd($_mGameSpd){ $this->_mGameSpd = $_mGameSpd; }

	/// @brief ゲーム終了アニメーションを返す
	public function getmEndAnim(){ return $this->_mEndAnim; }
	/// @brief ゲーム終了アニメーションを設定する
	public function setmEndAnim($_mEndAnim){ $this->_mEndAnim = $_mEndAnim; }

	/// @brief マスの数を返す
	public function getmMasuCntMenu(){ return $this->_mMasuCntMenu; }
	/// @brief マスの数を設定する
	public function setmMasuCntMenu($_mMasuCntMenu){ $this->_mMasuCntMenu = $_mMasuCntMenu; }

	/// @brief マスの数を返す
	public function getmMasuCnt(){ return $this->_mMasuCnt; }
	/// @brief マスの数を設定する
	public function setmMasuCnt($_mMasuCnt){ $this->_mMasuCnt = $_mMasuCnt; }

	/// @brief CPU対戦時のインターバル(msec)を返す
	public function getmPlayCpuInterVal(){ return $this->_mPlayCpuInterVal; }
	/// @brief CPU対戦時のインターバル(msec)を設定する
	public function setmPlayCpuInterVal($_mPlayCpuInterVal){ $this->_mPlayCpuInterVal = $_mPlayCpuInterVal; }

	/// @brief 描画のインターバル(msec)を返す
	public function getmPlayDrawInterVal(){ return $this->_mPlayDrawInterVal; }
	/// @brief 描画のインターバル(msec)を設定する
	public function setmPlayDrawInterVal($_mPlayDrawInterVal){ $this->_mPlayDrawInterVal = $_mPlayDrawInterVal; }

	/// @brief 終了アニメーション描画のインターバル(msec)を返す
	public function getmEndDrawInterVal(){ return $this->_mEndDrawInterVal; }
	/// @brief 終了アニメーション描画のインターバル(msec)を設定する
	public function setmEndDrawInterVal($_mEndDrawInterVal){ $this->_mEndDrawInterVal = $_mEndDrawInterVal; }

	/// @brief 終了アニメーションのインターバル(msec)を返す
	public function getmEndInterVal(){ return $this->_mEndInterVal; }
	/// @brief 終了アニメーションのインターバル(msec)を設定する
	public function setmEndInterVal($_mEndInterVal){ $this->_mEndInterVal = $_mEndInterVal; }

	/// @brief テーマを返す
	public function getmTheme(){ return $this->_mTheme; }
	/// @brief テーマを設定する
	public function setmTheme($_mTheme){ $this->_mTheme = $_mTheme; }

	/// @brief プレイヤー1の色を返す
	public function getmPlayerColor1(){ return $this->_mPlayerColor1; }
	/// @brief プレイヤー1の色を設定する
	public function setmPlayerColor1($_mPlayerColor1){ $this->_mPlayerColor1 = $_mPlayerColor1; }

	/// @brief プレイヤー2の色を返す
	public function getmPlayerColor2(){ return $this->_mPlayerColor2; }
	/// @brief プレイヤー2の色を設定する
	public function setmPlayerColor2($_mPlayerColor2){ $this->_mPlayerColor2 = $_mPlayerColor2; }

	/// @brief プレイヤー3の色を返す
	public function getmPlayerColor3(){ return $this->_mPlayerColor3; }
	/// @brief プレイヤー3の色を設定する
	public function setmPlayerColor3($_mPlayerColor3){ $this->_mPlayerColor3 = $_mPlayerColor3; }

	/// @brief プレイヤー4の色を返す
	public function getmPlayerColor4(){ return $this->_mPlayerColor4; }
	/// @brief プレイヤー4の色を設定する
	public function setmPlayerColor4($_mPlayerColor4){ $this->_mPlayerColor4 = $_mPlayerColor4; }

	/// @brief 背景の色を返す
	public function getmBackGroundColor(){ return $this->_mBackGroundColor; }
	/// @brief 背景の色を設定する
	public function setmBackGroundColor($_mBackGroundColor){ $this->_mBackGroundColor = $_mBackGroundColor; }

	/// @brief 枠線の色を返す
	public function getmBorderColor(){ return $this->_mBorderColor; }
	/// @brief 枠線の色を設定する
	public function setmBorderColor($_mBorderColor){ $this->_mBorderColor = $_mBorderColor; }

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
		$this->reset();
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
	///	@brief			リクエストから設定を作成
	///	@fn				fromRequest($data)
	///	@param[in]		$data	リクエストデータ
	///	@return			検証済み設定
	///
	////////////////////////////////////////////////////////////////////////////////
	public static function fromRequest($data)
	{
		$setting = new ReversiSetting();
		if(!is_array($data)) return $setting;
		$integerRules = array(
			'mMode' => array(0, 1), 'mType' => array(0, 3), 'mPlayer' => array(1, 4),
			'mAssist' => array(0, 1), 'mGameSpd' => array(0, 2), 'mEndAnim' => array(0, 1),
			'mMasuCntMenu' => array(0, 5), 'mMasuCnt' => array(6, 8, 10, 12, 14, 16),
			'mPlayCpuInterVal' => array(0, 10000), 'mPlayDrawInterVal' => array(0, 10000),
			'mEndDrawInterVal' => array(0, 10000), 'mEndInterVal' => array(0, 10000)
		);
		foreach($integerRules as $key => $rule){
			if(!array_key_exists($key, $data)) continue;
			$value = $data[$key];
			if(is_int($value)) $number = $value;
			elseif(is_string($value) && preg_match('/\A(0|[1-9][0-9]{0,8})\z/', $value)) $number = (int)$value;
			else continue;
			$valid = $key === 'mMasuCnt' ? in_array($number, $rule, true) : $number >= $rule[0] && $number <= $rule[1];
			if($valid) $setting->{'set'. $key}($number);
		}
		$stringRules = array(
			'mTheme' => '/\A[A-Za-z0-9]{1,32}\z/',
			'mPlayerColor1' => '/\A#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?\z/',
			'mPlayerColor2' => '/\A#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?\z/',
			'mPlayerColor3' => '/\A#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?\z/',
			'mPlayerColor4' => '/\A#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?\z/',
			'mBackGroundColor' => '/\A#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?\z/',
			'mBorderColor' => '/\A#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?\z/'
		);
		foreach($stringRules as $key => $pattern){
			if(isset($data[$key]) && is_string($data[$key]) && preg_match($pattern, $data[$key])) $setting->{'set'. $key}($data[$key]);
		}
		return $setting;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リセット
	///	@fn				reset()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reset()
	{
		$this->_mMode				= ReversiConst::$DEF_MODE_ONE;				// 現在のモード
		$this->_mType				= ReversiConst::$DEF_TYPE_NOR;				// 現在のタイプ
		$this->_mPlayer				= ReversiConst::$REVERSI_STS_BLACK;			// プレイヤーの色
		$this->_mAssist				= ReversiConst::$DEF_ASSIST_ON;				// アシスト
		$this->_mGameSpd			= ReversiConst::$DEF_GAME_SPD_MID;			// ゲームスピード
		$this->_mEndAnim			= ReversiConst::$DEF_END_ANIM_ON;			// ゲーム終了アニメーション
		$this->_mMasuCntMenu		= ReversiConst::$DEF_MASU_CNT_12;			// マスの数
		$this->_mMasuCnt			= ReversiConst::$DEF_MASU_CNT_12_VAL;		// マスの数
		$this->_mPlayCpuInterVal	= ReversiConst::$DEF_GAME_SPD_MID_VAL2;		// CPU対戦時のインターバル(msec)
		$this->_mPlayDrawInterVal	= ReversiConst::$DEF_GAME_SPD_MID_VAL;		// 描画のインターバル(msec)
		$this->_mEndDrawInterVal	= 100;										// 終了アニメーション描画のインターバル(msec)
		$this->_mEndInterVal		= 500;										// 終了アニメーションのインターバル(msec)
		$this->_mTheme				= "Darkly";									// テーマ
		$this->_mPlayerColor1		= "#000000";								// プレイヤー1の色
		$this->_mPlayerColor2		= "#FFFFFF";								// プレイヤー2の色
		$this->_mPlayerColor3		= "#FF0000";								// プレイヤー1の色
		$this->_mPlayerColor4		= "#0000FF";								// プレイヤー2の色
		$this->_mBackGroundColor	= "#00FF00";								// 背景の色
		$this->_mBorderColor		= "#000000";								// 枠線の色
	}
}

?>
