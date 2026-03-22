<?php

class DiscordNotifier {

    private string $webhookUrl;

    // Couleurs d'embed par type
    private const COLORS = [
        'deal_good'    => 0x22C55E, // vert
        'deal_great'   => 0xEAB308, // jaune
        'deal_insane'  => 0xEF4444, // rouge
        'price_target' => 0x6366F1, // indigo
        'price_drop'   => 0x3B82F6, // bleu
        'info'         => 0x8B5CF6, // violet
    ];

    public function __construct(string $webhookUrl) {
        $this->webhookUrl = $webhookUrl;
    }

    /**
     * Envoyer une notification de deal trouvé
     */
    public function sendDealAlert(
        string $skinName,
        float $price,
        float $avgPrice,
        float $discount,
        string $dealLevel,
        ?float $floatValue = null,
        ?string $listingId = null
    ): bool {
        $colorKey = 'deal_' . $dealLevel;
        $levelEmoji = match ($dealLevel) {
            'insane' => '🔥',
            'great'  => '⭐',
            default  => '✅',
        };
        $levelLabel = strtoupper($dealLevel);

        $fields = [
            [
                'name' => '💰 Prix',
                'value' => '**$' . number_format($price, 2) . '**',
                'inline' => true,
            ],
            [
                'name' => '📊 Prix moyen',
                'value' => '$' . number_format($avgPrice, 2),
                'inline' => true,
            ],
            [
                'name' => '📉 Réduction',
                'value' => '**-' . round($discount, 1) . '%**',
                'inline' => true,
            ],
        ];

        if ($floatValue !== null) {
            $wear = $this->getWearName($floatValue);
            $fields[] = [
                'name' => '🎯 Float',
                'value' => number_format($floatValue, 10) . "\n" . $wear,
                'inline' => true,
            ];
        }

        $fields[] = [
            'name' => '🏷️ Niveau',
            'value' => $levelEmoji . ' ' . $levelLabel,
            'inline' => true,
        ];

        $savings = round($avgPrice - $price, 2);
        $fields[] = [
            'name' => '💵 Économie',
            'value' => '**$' . number_format($savings, 2) . '**',
            'inline' => true,
        ];

        $embed = [
            'title' => $levelEmoji . ' Deal ' . $levelLabel . ' détecté !',
            'description' => '**' . $skinName . '**',
            'color' => self::COLORS[$colorKey] ?? self::COLORS['info'],
            'fields' => $fields,
            'footer' => [
                'text' => 'FloatSniper • ' . date('d/m/Y H:i'),
            ],
            'timestamp' => date('c'),
        ];

        if ($listingId) {
            $embed['url'] = 'https://csfloat.com/item/' . $listingId;
        }

        return $this->send([
            'username' => 'FloatSniper',
            'avatar_url' => 'https://csfloat.com/assets/icon.png',
            'embeds' => [$embed],
        ]);
    }

    /**
     * Envoyer une notification de prix cible atteint
     */
    public function sendPriceTargetAlert(
        string $skinName,
        float $currentPrice,
        float $targetPrice
    ): bool {
        $diff = round($targetPrice - $currentPrice, 2);

        $embed = [
            'title' => '🎯 Prix cible atteint !',
            'description' => '**' . $skinName . '**',
            'color' => self::COLORS['price_target'],
            'fields' => [
                [
                    'name' => '💰 Prix actuel',
                    'value' => '**$' . number_format($currentPrice, 2) . '**',
                    'inline' => true,
                ],
                [
                    'name' => '🎯 Votre cible',
                    'value' => '$' . number_format($targetPrice, 2),
                    'inline' => true,
                ],
                [
                    'name' => '📉 Sous la cible de',
                    'value' => '**$' . number_format($diff, 2) . '**',
                    'inline' => true,
                ],
            ],
            'footer' => [
                'text' => 'FloatSniper • ' . date('d/m/Y H:i'),
            ],
            'timestamp' => date('c'),
        ];

        return $this->send([
            'username' => 'FloatSniper',
            'avatar_url' => 'https://csfloat.com/assets/icon.png',
            'embeds' => [$embed],
        ]);
    }

    /**
     * Envoyer un résumé de scan
     */
    public function sendScanSummary(
        int $scanned,
        int $dealsFound,
        int $alertsCreated,
        array $items = []
    ): bool {
        if ($dealsFound === 0 && $alertsCreated === 0) {
            return true; // Pas besoin d'envoyer si rien de nouveau
        }

        $description = "**{$scanned}** skins scannés\n";
        $description .= "**{$dealsFound}** deals trouvés\n";
        $description .= "**{$alertsCreated}** alertes créées";

        // Lister les items avec des deals
        $dealItems = array_filter($items, fn($i) => ($i['deals'] ?? 0) > 0);
        if (!empty($dealItems)) {
            $description .= "\n\n**Skins avec deals :**\n";
            foreach (array_slice($dealItems, 0, 10) as $item) {
                $description .= '• ' . $item['name'] . ' (' . $item['deals'] . " deal(s))\n";
            }
        }

        $embed = [
            'title' => '📋 Résumé du scan',
            'description' => $description,
            'color' => $dealsFound > 0 ? self::COLORS['deal_good'] : self::COLORS['info'],
            'footer' => [
                'text' => 'FloatSniper • ' . date('d/m/Y H:i'),
            ],
            'timestamp' => date('c'),
        ];

        return $this->send([
            'username' => 'FloatSniper',
            'avatar_url' => 'https://csfloat.com/assets/icon.png',
            'embeds' => [$embed],
        ]);
    }

    /**
     * Envoyer le payload au webhook Discord
     */
    private function send(array $payload): bool {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->webhookUrl,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Discord retourne 204 No Content en cas de succès
        return $httpCode >= 200 && $httpCode < 300;
    }

    /**
     * Nom de l'usure à partir du float
     */
    private function getWearName(float $float): string {
        if ($float < 0.07) return 'Factory New';
        if ($float < 0.15) return 'Minimal Wear';
        if ($float < 0.38) return 'Field-Tested';
        if ($float < 0.45) return 'Well-Worn';
        return 'Battle-Scarred';
    }
}
