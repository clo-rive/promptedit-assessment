<?php

namespace App\Services;

final class PricingCalculator
{
    private const MARKUP_PERCENT = 125; // coût + 25 %

    /** $ par 1M de tokens -> nano-dollars par token ("12.50" => 12500). */
    private function nanoPerToken(string $ratePerMillion): int
    {
        return (int) round((float) $ratePerMillion * 1000);
    }

    /** Coût Pixelforge (nano-dollars). */
    public function providerCost(array $rates, int $text, int $image, int $output, int $reasoning): int
    {
        return $text * $this->nanoPerToken($rates['input_text_tokens'])
             + $image * $this->nanoPerToken($rates['input_image_tokens'])
             + $output * $this->nanoPerToken($rates['output_tokens'])
             + $reasoning * $this->nanoPerToken($rates['reasoning_tokens']);
    }

    /** Prix facturé à l'utilisateur : +25 %, arrondi au nano-dollar supérieur. */
    public function charge(int $providerNano): int
    {
        return intdiv($providerNano * self::MARKUP_PERCENT + 99, 100);
    }

    /** Estimation avant envoi, depuis le pricing en cache. */
    public function estimate(array $pricing, int $promptChars, string $size, string $quality, int $referenceCount): array
    {
        $rates = $pricing['rates'];
        $t = $pricing['tokens'];

        $variance = (int) round($t['text_token_variance'] * 100); // 15
        $text = (int) ceil($promptChars / $t['characters_per_text_token']);
        $textMin = intdiv($text * (100 - $variance), 100);
        $textMax = intdiv($text * (100 + $variance) + 99, 100);

        $image = $referenceCount * $t['per_reference_image'];
        $output = $t['output'][$quality][$size];
        $r = $t['reasoning'][$quality];

        $min = $this->charge($this->providerCost($rates, $textMin, $image, $output, $r['min']));
        $max = $this->charge($this->providerCost($rates, $textMax, $image, $output, $r['max']));
        $mid = $this->charge($this->providerCost($rates, $text, $image, $output, intdiv($r['min'] + $r['max'], 2)));

        // return [
        //     'estimate' => $this->format($mid),
        //     'min' => $this->format($min),
        //     'max' => $this->format($max),
        //     'max_nano' => $max, // pour vérifier le solde
        // ];
        return [
            'estimate' => $this->format($mid),
            'min' => $this->format($min),
            'max' => $this->format($max),
            'estimate_nano' => $mid,
            'min_nano' => $min,
            'max_nano' => $max,
        ];
    }

    /** Coût réel une fois la génération terminée, avec les rates de LA génération. */
    public function actual(array $rates, array $usage): array
    {
        $provider = $this->providerCost(
            $rates,
            $usage['input_text_tokens'],
            $usage['input_image_tokens'],
            $usage['output_tokens'],
            $usage['reasoning_tokens'],
        );

        return ['provider_nano' => $provider, 'charged_nano' => $this->charge($provider)];
    }

    /** Affichage seulement (jamais pour calculer). */
    public function format(int $nano, int $decimals = 4): string
    {
        return number_format($nano / 1_000_000_000, $decimals, '.', '');
    }
}
