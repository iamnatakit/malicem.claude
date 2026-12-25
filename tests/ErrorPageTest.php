<?php

namespace App\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ErrorPageTest extends WebTestCase
{
    public function testUnknownUrlShowsThaiNotFoundPage(): void
    {
        // Debug mode would show Symfony's exception page instead.
        $client = static::createClient(['debug' => false]);
        $client->request('GET', '/no-such-page');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'ไม่พบหน้าที่ต้องการ');
    }

    #[DataProvider('statusCodes')]
    public function testEveryStatusHasThaiMessage(int $code, string $heading): void
    {
        $html = static::getContainer()->get('twig')->render('@Twig/Exception/error.html.twig', ['status_code' => $code]);

        self::assertStringContainsString('<h1>'.$heading.'</h1>', $html);
    }

    public static function statusCodes(): iterable
    {
        yield [403, 'ไม่สามารถทำรายการนี้ได้'];
        yield [405, 'ไม่สามารถดำเนินการตามคำขอได้'];
        yield [500, 'ระบบขัดข้อง'];
        yield [503, 'ระบบปิดให้บริการชั่วคราว'];
    }
}
