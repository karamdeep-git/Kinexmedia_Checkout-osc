<?php

declare(strict_types=1);

namespace Kinexmedia\Checkout\Plugin\Quote;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Api\Data\PaymentMethodInterface;
use Magento\Quote\Model\PaymentMethodManagement;
use Magento\Store\Model\ScopeInterface;

/**
 * Same allowlist as DefaultConfigProviderPlugin so checkout quote only sees allowed methods.
 */
class PaymentMethodManagementPlugin
{
    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @param list<PaymentMethodInterface> $result
     * @return list<PaymentMethodInterface>
     */
    public function afterGetList(PaymentMethodManagement $subject, array $result, $cartId): array
    {
        if (!$this->isOscEnabled() || !$this->isPaymentAllowlistEnabled()) {
            return $result;
        }

        $allowed = $this->getAllowedPaymentCodes();
        if ($allowed === []) {
            return $result;
        }

        $filtered = array_values(array_filter(
            $result,
            static function (PaymentMethodInterface $method) use ($allowed): bool {
                $code = strtolower((string) $method->getCode());

                return $code !== '' && in_array($code, $allowed, true);
            }
        ));

        if ($filtered !== []) {
            return $filtered;
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private function getAllowedPaymentCodes(): array
    {
        $raw = (string) $this->scopeConfig->getValue(
            'kinexmedia/checkout/payment_allowlist',
            ScopeInterface::SCOPE_STORE
        );
        $parts = array_map('trim', explode(',', strtolower($raw)));
        $parts = array_filter($parts, static function (string $c): bool {
            return $c !== '';
        });

        return array_values(array_unique($parts));
    }

    private function isOscEnabled(): bool
    {
        return (bool) $this->scopeConfig->getValue(
            'kinexmedia/checkout/enable_osc',
            ScopeInterface::SCOPE_STORE
        );
    }

    private function isPaymentAllowlistEnabled(): bool
    {
        return (bool) $this->scopeConfig->getValue(
            'kinexmedia/checkout/enable_payment_allowlist',
            ScopeInterface::SCOPE_STORE
        );
    }
}
