<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestSettingRequest.php
///	@brief			リクエストから設定を作る処理のテストドライバー
///	@author			Yuta Yoshinaga
///	@date			2026.12.30
///
/// Copyright (c) 2026 Yuta Yoshinaga. All Rights reserved.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Model/ReversiSetting.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		TestSettingRequest
///	@brief		リクエストから設定を作る処理のテストドライバー
///
////////////////////////////////////////////////////////////////////////////////
class TestSettingRequest
{
	////////////////////////////////////////////////////////////////////////////////
	///	@brief			設定値の一覧
	///	@fn				read($setting)
	///	@param[in]		$setting	設定
	///	@return			項目名をキーにした配列
	///
	////////////////////////////////////////////////////////////////////////////////
	private function read($setting)
	{
		$values = array();
		foreach(array_keys($this->defaults()) as $key) $values[$key] = $setting->{"get". $key}();
		return $values;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			既定値
	///	@fn				defaults()
	///	@return			項目名をキーにした配列
	///
	////////////////////////////////////////////////////////////////////////////////
	private function defaults()
	{
		return array(
			"mMode" => 0, "mType" => 1, "mPlayer" => 1, "mAssist" => 1, "mGameSpd" => 1, "mEndAnim" => 1,
			"mMasuCntMenu" => 3, "mMasuCnt" => 12,
			"mPlayCpuInterVal" => 500, "mPlayDrawInterVal" => 50, "mEndDrawInterVal" => 100, "mEndInterVal" => 500,
			"mTheme" => "Darkly", "mPlayerColor1" => "#000000", "mPlayerColor2" => "#FFFFFF", "mPlayerColor3" => "#FF0000", "mPlayerColor4" => "#0000FF",
			"mBackGroundColor" => "#00FF00", "mBorderColor" => "#000000"
		);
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
		echo "[TestSettingRequest] Start\n";
		echo "**************************\n";

		// 名前, リクエスト, 既定値と違う項目
		$other = array(
			"mMode" => 1, "mType" => 0, "mPlayer" => 4, "mAssist" => 0, "mGameSpd" => 2, "mEndAnim" => 0,
			"mMasuCntMenu" => 5, "mMasuCnt" => 16,
			"mPlayCpuInterVal" => 1000, "mPlayDrawInterVal" => 10000, "mEndDrawInterVal" => 0, "mEndInterVal" => 9999,
			"mTheme" => "Cerulean", "mPlayerColor1" => "#123", "mPlayerColor2" => "#abcdef", "mPlayerColor3" => "#ABCDEF", "mPlayerColor4" => "#456789",
			"mBackGroundColor" => "#fff", "mBorderColor" => "#789"
		);
		$cases = array(
			array("valid integers", $other, $other),
			array("valid strings as the page sends them", array_map("strval", $other), $other),
			array("an empty request", array(), array()),
			array("a string instead of a list", "x", array()),
			array("NULL", NULL, array()),
			array("an unknown key", array("mOther" => 1, 0 => 1), array()),
		);
		// 項目, 受け付ける値, 受け付けない値
		$sizes = array(6, 8, 10, 12, 14, 16);
		$interval = array(array(0, 1, 9999, 10000), array(-1, 10001, "1e3", ""));
		$rules = array(
			"mMode" => array(array(0, 1), array(-1, 2)),
			"mType" => array(array(0, 1), array(-1, 2)),
			"mPlayer" => array(array(1, 2, 3, 4), array(0, 5)),
			"mAssist" => array(array(0, 1), array(-1, 2)),
			"mGameSpd" => array(array(0, 1, 2), array(-1, 3)),
			"mEndAnim" => array(array(0, 1), array(-1, 2)),
			"mMasuCntMenu" => array(array(0, 1, 2, 3, 4, 5), array(-1, 6)),
			"mMasuCnt" => array($sizes, array(0, 1, 5, 7, 9, 11, 15, 17, 18, 20, 1000, -8, "8abc", " 8", "8\n", "08x", "")),
			"mPlayCpuInterVal" => $interval, "mPlayDrawInterVal" => $interval, "mEndDrawInterVal" => $interval, "mEndInterVal" => $interval,
			"mTheme" => array(array("Cosmo", "Yeti"), array("", "../x", "a b", "Yeti\n", "<script>", str_repeat("a", 33))),
		);
		$colors = array(array("#abc", "#A1b2C3"), array("", "abc", "#ab", "#abcd", "#ggg", "#abcdef\n", "red", "<script>"));
		foreach(array("mPlayerColor1", "mPlayerColor2", "mPlayerColor3", "mPlayerColor4", "mBackGroundColor", "mBorderColor") as $key) $rules[$key] = $colors;
		foreach($rules as $key => $rule){
			foreach($rule[0] as $value){
				$cases[] = array($key. " accepts ". json_encode($value), array($key => (string)$value), array($key => $value));
			}
			foreach(array_merge($rule[1], array(array(1), NULL, true, 8.5)) as $value){
				$cases[] = array($key. " ignores ". json_encode($value), array($key => $value), array());
			}
		}

		foreach($cases as $case){
			$allCnt++;
			$problem = "";
			try{
				$got = $this->read(ReversiSetting::fromRequest($case[1]));
				$want = array_merge($this->defaults(), $case[2]);
				if($got !== $want) $problem = "got ". json_encode(array_diff_assoc($got, $want));
			}catch(\Throwable $e){
				$problem = $e->getMessage();
			}
			if($problem === ""){								echo " - [OK] ". $case[0]. " SUCCESS\n";$curCnt++;}
			else												echo " - [Error] ". $case[0]. " ". $problem. " FAILUR\n";
		}

		echo "[TestSettingRequest] End ". $curCnt. " / ". $allCnt. (($curCnt == $allCnt) ? " SUCCESS" : " FAILUR"). "\n";
		echo "**************************\n";
	}
}

?>
