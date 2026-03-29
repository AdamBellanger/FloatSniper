<?php

class BitSkinsClient {
    private string $baseUrl = 'https://api.bitskins.com';

    /**
     * BitSkins public endpoint does not support filtering by exact name.
     * Exact search requires an authenticated API key (X-API-Key header).
     * Returns null until API key is configured in .env (BITSKINS_API_KEY).
     */
    public function getItemPrice(string $marketHashName): ?array {
        return null;
    }
}
