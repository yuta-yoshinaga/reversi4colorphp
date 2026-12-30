<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiSettingTest.php
///	@brief			アプリ設定クラスのテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiSetting.php';
require_once __DIR__ . '/../Model/ReversiConst.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiSettingTest
///	@brief			アプリ設定クラスのテスト
////////////////////////////////////////////////////////////////////////////////
final class ReversiSettingTest extends TestCase
{
	private ReversiSetting $setting;

	/// 各テスト用に新しい設定を作る。
	protected function setUp(): void
	{
		$this->setting = new ReversiSetting();
	}

	/// 設定オブジェクトを生成できることを確認する。
	public function testConstruct(): void
	{
		self::assertInstanceOf(ReversiSetting::class, new ReversiSetting());
	}

	/// 初期値と getter の対応を返す。
	public static function getterCases(): array
	{
		return array(
			'mMode' => array('getmMode', ReversiConst::$DEF_MODE_ONE),
			'mType' => array('getmType', ReversiConst::$DEF_TYPE_NOR),
			'mPlayer' => array('getmPlayer', ReversiConst::$REVERSI_STS_BLACK),
			'mAssist' => array('getmAssist', ReversiConst::$DEF_ASSIST_ON),
			'mGameSpd' => array('getmGameSpd', ReversiConst::$DEF_GAME_SPD_MID),
			'mEndAnim' => array('getmEndAnim', ReversiConst::$DEF_END_ANIM_ON),
			'mMasuCntMenu' => array('getmMasuCntMenu', ReversiConst::$DEF_MASU_CNT_12),
			'mPlayCpuInterVal' => array('getmPlayCpuInterVal', ReversiConst::$DEF_GAME_SPD_MID_VAL2),
			'mPlayDrawInterVal' => array('getmPlayDrawInterVal', ReversiConst::$DEF_GAME_SPD_MID_VAL),
			'mEndDrawInterVal' => array('getmEndDrawInterVal', 100),
			'mEndInterVal' => array('getmEndInterVal', 500),
			'mTheme' => array('getmTheme', 'Darkly'),
			'mPlayerColor1' => array('getmPlayerColor1', '#000000'),
			'mPlayerColor2' => array('getmPlayerColor2', '#FFFFFF'),
			'mPlayerColor3' => array('getmPlayerColor3', '#FF0000'),
			'mPlayerColor4' => array('getmPlayerColor4', '#0000FF'),
			'mBackGroundColor' => array('getmBackGroundColor', '#00FF00'),
			'mBorderColor' => array('getmBorderColor', '#000000'),
		);
	}

	/// setter、getter、設定値の対応を返す。
	public static function setterCases(): array
	{
		return array(
			'mMode' => array('setmMode', 'getmMode', 0),
			'mType' => array('setmType', 'getmType', 0),
			'mPlayer' => array('setmPlayer', 'getmPlayer', 0),
			'mAssist' => array('setmAssist', 'getmAssist', 0),
			'mGameSpd' => array('setmGameSpd', 'getmGameSpd', 0),
			'mEndAnim' => array('setmEndAnim', 'getmEndAnim', 0),
			'mMasuCntMenu' => array('setmMasuCntMenu', 'getmMasuCntMenu', 0),
			'mPlayCpuInterVal' => array('setmPlayCpuInterVal', 'getmPlayCpuInterVal', 0),
			'mPlayDrawInterVal' => array('setmPlayDrawInterVal', 'getmPlayDrawInterVal', 0),
			'mEndDrawInterVal' => array('setmEndDrawInterVal', 'getmEndDrawInterVal', 0),
			'mEndInterVal' => array('setmEndInterVal', 'getmEndInterVal', 0),
			'mTheme' => array('setmTheme', 'getmTheme', 'TEST'),
			'mPlayerColor1' => array('setmPlayerColor1', 'getmPlayerColor1', 'TEST'),
			'mPlayerColor2' => array('setmPlayerColor2', 'getmPlayerColor2', 'TEST'),
			'mPlayerColor3' => array('setmPlayerColor3', 'getmPlayerColor3', 'TEST'),
			'mPlayerColor4' => array('setmPlayerColor4', 'getmPlayerColor4', 'TEST'),
			'mBackGroundColor' => array('setmBackGroundColor', 'getmBackGroundColor', 'TEST'),
			'mBorderColor' => array('setmBorderColor', 'getmBorderColor', 'TEST'),
		);
	}

	/// 初期値が各 getter から返ることを確認する。
	#[DataProvider('getterCases')]
	public function testGetter(string $getter, $expected): void
	{
		self::assertSame($expected, $this->setting->$getter());
	}

	/// setter で設定した値を getter で取得できることを確認する。
	#[DataProvider('setterCases')]
	public function testSetter(string $setter, string $getter, $value): void
	{
		$this->setting->$setter($value);
		self::assertSame($value, $this->setting->$getter());
	}

	/// reset がすべての設定を初期値に戻すことを確認する。
	public function testReset(): void
	{
		foreach (self::setterCases() as $case) {
			$this->setting->{$case[0]}(is_string($case[2]) ? 'changed' : 999);
		}
		$this->setting->reset();
		$problems = array();
		foreach (self::getterCases() as $case) {
			if ($this->setting->{$case[0]}() !== $case[1]) $problems[] = $case[0];
		}
		self::assertSame(array(), $problems);
	}

	/// 古い request 入力と期待値の全組み合わせを返す。
	public static function requestCases(): array
	{
		$defaults = array('mMode' => 0, 'mType' => 1, 'mPlayer' => 1, 'mAssist' => 1, 'mGameSpd' => 1, 'mEndAnim' => 1, 'mMasuCntMenu' => 3, 'mMasuCnt' => 12, 'mPlayCpuInterVal' => 500, 'mPlayDrawInterVal' => 50, 'mEndDrawInterVal' => 100, 'mEndInterVal' => 500, 'mTheme' => 'Darkly', 'mPlayerColor1' => '#000000', 'mPlayerColor2' => '#FFFFFF', 'mPlayerColor3' => '#FF0000', 'mPlayerColor4' => '#0000FF', 'mBackGroundColor' => '#00FF00', 'mBorderColor' => '#000000');
		$other = array('mMode' => 1, 'mType' => 0, 'mPlayer' => 4, 'mAssist' => 0, 'mGameSpd' => 2, 'mEndAnim' => 0, 'mMasuCntMenu' => 5, 'mMasuCnt' => 16, 'mPlayCpuInterVal' => 1000, 'mPlayDrawInterVal' => 10000, 'mEndDrawInterVal' => 0, 'mEndInterVal' => 9999, 'mTheme' => 'Cerulean', 'mPlayerColor1' => '#123', 'mPlayerColor2' => '#abcdef', 'mPlayerColor3' => '#ABCDEF', 'mPlayerColor4' => '#456789', 'mBackGroundColor' => '#fff', 'mBorderColor' => '#789');
		$cases = array('valid integers' => array($other, $other), 'valid strings as the page sends them' => array(array_map('strval', $other), $other), 'an empty request' => array(array(), array()), 'a string instead of a list' => array('x', array()), 'NULL' => array(NULL, array()), 'an unknown key' => array(array('mOther' => 1, 0 => 1), array()));
		$sizes = array(6, 8, 10, 12, 14, 16);
		$interval = array(array(0, 1, 9999, 10000), array(-1, 10001, '1e3', ''));
		$rules = array('mMode' => array(array(0, 1), array(-1, 2)), 'mType' => array(array(0, 1, 2, 3), array(-1, 4)), 'mPlayer' => array(array(1, 2, 3, 4), array(0, 5)), 'mAssist' => array(array(0, 1), array(-1, 2)), 'mGameSpd' => array(array(0, 1, 2), array(-1, 3)), 'mEndAnim' => array(array(0, 1), array(-1, 2)), 'mMasuCntMenu' => array(array(0, 1, 2, 3, 4, 5), array(-1, 6)), 'mMasuCnt' => array($sizes, array(0, 1, 5, 7, 9, 11, 15, 17, 18, 20, 1000, -8, '8abc', ' 8', "8\n", '08x', '')), 'mPlayCpuInterVal' => $interval, 'mPlayDrawInterVal' => $interval, 'mEndDrawInterVal' => $interval, 'mEndInterVal' => $interval, 'mTheme' => array(array('Cosmo', 'Yeti'), array('', '../x', 'a b', "Yeti\n", '<script>', str_repeat('a', 33))));
		$colors = array(array('#abc', '#A1b2C3'), array('', 'abc', '#ab', '#abcd', '#ggg', "#abcdef\n", 'red', '<script>'));
		foreach (array('mPlayerColor1', 'mPlayerColor2', 'mPlayerColor3', 'mPlayerColor4', 'mBackGroundColor', 'mBorderColor') as $key) $rules[$key] = $colors;
		foreach ($rules as $key => $rule) {
			foreach ($rule[0] as $value) $cases[$key . ' accepts ' . json_encode($value)] = array(array($key => (string)$value), array($key => $value));
			foreach (array_merge($rule[1], array(array(1), NULL, true, 8.5)) as $value) $cases[$key . ' ignores ' . json_encode($value)] = array(array($key => $value), array());
		}
		$result = array();
		foreach ($cases as $name => $case) $result[$name] = array($case[0], array_merge($defaults, $case[1]));
		return $result;
	}

	/// 古い request 各入力の全設定値を確認する。
	#[DataProvider('requestCases')]
	public function testFromRequest($request, array $expected): void
	{
		self::assertSame($expected, $this->readSetting(ReversiSetting::fromRequest($request)));
	}

	/// 設定 getter の値を古い request テストの順で返す。
	private function readSetting(ReversiSetting $setting): array
	{
		$names = array('mMode', 'mType', 'mPlayer', 'mAssist', 'mGameSpd', 'mEndAnim', 'mMasuCntMenu', 'mMasuCnt', 'mPlayCpuInterVal', 'mPlayDrawInterVal', 'mEndDrawInterVal', 'mEndInterVal', 'mTheme', 'mPlayerColor1', 'mPlayerColor2', 'mPlayerColor3', 'mPlayerColor4', 'mBackGroundColor', 'mBorderColor');
		$values = array();
		foreach ($names as $name) $values[$name] = $setting->{'get' . $name}();
		return $values;
	}

}
