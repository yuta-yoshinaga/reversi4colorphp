<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiPlay.php';

final class ReversiPlayTest extends TestCase
{
	public static function getters(): array
	{
		return array(
			array('getmReversi', null), array('getmSetting', null), array('getmCurColor', 0),
			array('getmCpu', null), array('getmEdge', null), array('getmPassEnaB', 0),
			array('getmPassEnaW', 0), array('getmGameEndSts', 0), array('getmPlayLock', 0),
			array('getViewMsgDlg', null), array('getDrawSingle', null), array('getCurColMsg', null), array('getCurStsMsg', null),
		);
	}

	public static function setters(): array
	{
		return array(
			array('getmReversi', 'setmReversi'), array('getmSetting', 'setmSetting'), array('getmCurColor', 'setmCurColor'),
			array('getmCpu', 'setmCpu'), array('getmEdge', 'setmEdge'), array('getmPassEnaB', 'setmPassEnaB'),
			array('getmPassEnaW', 'setmPassEnaW'), array('getmGameEndSts', 'setmGameEndSts'), array('getmPlayLock', 'setmPlayLock'),
			array('getViewMsgDlg', 'setViewMsgDlg'), array('getDrawSingle', 'setDrawSingle'), array('getCurColMsg', 'setCurColMsg'), array('getCurStsMsg', 'setCurStsMsg'),
		);
	}

	public static function methodCalls(): array
	{
		return array(
			array('reversiPlay', array(0, 0)), array('reversiPlayEnd', array()),
			array('reversiPlayPass', array(1)), array('drawUpdate', array(1)),
			array('drawUpdateForcibly', array(1)), array('reset', array()),
			array('gameEndAnimExec', array()), array('sendDrawMsg', array(0, 0)),
			array('sendDrawInfoMsg', array(0, 0)),
		);
	}

	/// コンストラクタがプレイクラスを生成することを確認する。
	public function testConstructsPlay(): void
	{
		self::assertSame(true, (new ReversiPlay()) instanceof ReversiPlay);
	}

	/// 初期 getter の戻り値が旧テストの値を満たすことを確認する。
	#[DataProvider('getters')]
	public function testInitialGetters(string $getter, mixed $expected): void
	{
		$value = (new ReversiPlay())->$getter();
		if ($expected === null) self::assertSame(false, $value === null);
		else self::assertSame($expected, $value);
	}

	/// 各 setter が設定値を getter に保持することを確認する。
	#[DataProvider('setters')]
	public function testSetters(string $getter, string $setter): void
	{
		$play = new ReversiPlay();
		$value = array('legacy setter' => $setter);
		$play->$setter($value);
		self::assertSame($value, $play->$getter());
	}

	/// 黒の次色が白であるという旧テストの確認を保つ。
	public function testNextColorAfterBlackIsWhite(): void
	{
		self::assertSame(2, (new ReversiPlay())->getNextCol(1));
	}

	/// 旧テストで呼び出していた各 public method が実行できることを確認する。
	#[DataProvider('methodCalls')]
	public function testPublicMethodsCanBeCalled(string $method, array $arguments): void
	{
		$play = new ReversiPlay();
		$play->$method(...$arguments);
		self::assertSame(true, true);
	}
}
