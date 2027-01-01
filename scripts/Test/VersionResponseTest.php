<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			VersionResponseTest.php
///	@brief			デプロイ版応答テスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Controller/VersionResponse.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			VersionResponseTest
///	@brief			デプロイ版の応答本文を確認するクラス
////////////////////////////////////////////////////////////////////////////////
final class VersionResponseTest extends TestCase
{
	/// @brief 値ありと値なしの応答本文を確認する。
	public function testBody(): void
	{
		self::assertSame("0123456789abcdef\n", VersionResponse::body('0123456789abcdef'));
		self::assertSame("unknown\n", VersionResponse::body(''));
		self::assertSame("unknown\n", VersionResponse::body(false));
	}
}

?>
