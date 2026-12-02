<?php
declare(strict_types=1);

namespace Omnipay\Stripe\Message\Checkout;

use Omnipay\Common\Http\ClientInterface;
use Omnipay\Stripe\CheckoutGateway;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

class PurchaseRequestTest extends TestCase
{
    public function testPaymentSendsMetadataToThePaymentIntent(): void
    {
        $body = $this->createMock(StreamInterface::class);
        $body->method('getContents')->willReturn('{"object":"checkout.session","id":"cs_test_order"}');
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getBody')->willReturn($body);
        $response->method('getHeaders')->willReturn([]);

        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->once())->method('request')->with(
            'POST',
            'https://api.stripe.com/v1/checkout/sessions',
            $this->anything(),
            $this->callback(static function (string $body): bool {
                parse_str($body, $parameters);

                return ($parameters['payment_intent_data']['metadata'] ?? null) === ['order_id' => '1234'];
            }),
        )->willReturn($response);
        $gateway = new CheckoutGateway($client);
        $gateway->setApiKey('sk_test_mock');

        $gateway->purchase(['mode' => 'payment', 'metadata' => ['order_id' => '1234']])->send();
    }

    public function testPaymentWithoutMetadataOmitsPaymentIntentData(): void
    {
        $gateway = new CheckoutGateway($this->createMock(ClientInterface::class));
        $request = $gateway->purchase(['mode' => 'payment']);

        $this->assertArrayNotHasKey('payment_intent_data', $request->getData());
    }

    public function testSetupOmitsPaymentIntentData(): void
    {
        $gateway = new CheckoutGateway($this->createMock(ClientInterface::class));
        $request = $gateway->purchase(['mode' => 'setup', 'metadata' => ['order_id' => '1234']]);

        $this->assertArrayNotHasKey('payment_intent_data', $request->getData());
    }
}
