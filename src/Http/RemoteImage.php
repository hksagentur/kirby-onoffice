<?php

namespace Hks\OnOffice\Http;

use CurlHandle;
use Kirby\Image\Dimensions;

class RemoteImage
{
    public static array $defaults = [
        'headerBytes' => 32768,
        'timeout' => 5,
        'connectTimeout' => 3,
    ];

    protected ?CurlHandle $curl = null;

    protected ?string $content = null;

    protected ?int $code = null;
    protected ?string $error = null;

    public function __construct(
        public string $url,
        public array $options = [],
    ) {
        $this->options = [
            ...static::$defaults,
            ...$options,
        ];
    }

    public static function get(string $url, array $options = []): static
    {
        return (new static($url, $options))->fetch();
    }

    /**
     * @param string[] $urls
     * @return array<string, static>
     */
    public static function getMany(array $urls, array $options = []): array
    {
        $images = [];
        $pending = [];

        $multi = curl_multi_init();

        foreach (array_unique($urls) as $url) {
            $image = new static($url, $options);

            $handle = $image->open();

            $images[$url] = $image;
            $pending[spl_object_id($handle)] = $image;

            curl_multi_add_handle($multi, $handle);
        }

        do {
            $status = curl_multi_exec($multi, $running);

            if ($running) {
                curl_multi_select($multi);
            }
        } while ($running && $status === CURLM_OK);

        while ($message = curl_multi_info_read($multi)) {
            curl_multi_remove_handle($multi, $message['handle']);

            $pending[spl_object_id($message['handle'])]->complete($message['result']);
        }

        curl_multi_close($multi);

        return $images;
    }

    public function code(): ?int
    {
        return $this->code;
    }

    public function content(): ?string
    {
        return $this->content;
    }

    public function error(): ?string
    {
        return $this->error;
    }

    public function fetch(): static
    {
        $curl = $this->open();

        curl_exec($curl);

        return $this->complete(curl_errno($curl));
    }

    public function dimensions(): Dimensions
    {
        $size = $this->content ? @getimagesizefromstring($this->content) : false;

        if ($size === false || $size[0] <= 0 || $size[1] <= 0) {
            return new Dimensions(0, 0);
        }

        return new Dimensions($size[0], $size[1]);
    }

    protected function hasReadHeader(): bool
    {
        return strlen($this->content) >= $this->options['headerBytes'];
    }

    protected function open(): CurlHandle
    {
        $this->content = '';
        $this->code = null;
        $this->error = null;

        $this->curl = curl_init($this->url);

        curl_setopt_array($this->curl, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => $this->options['connectTimeout'],
            CURLOPT_TIMEOUT => $this->options['timeout'],
            CURLOPT_WRITEFUNCTION => function (CurlHandle $curl, string $chunk): int {
                $this->content .= $chunk;
                return $this->hasReadHeader() ? 0 : strlen($chunk);
            },
        ]);

        return $this->curl;
    }

    protected function complete(int $result): static
    {
        if ($result === CURLE_WRITE_ERROR && $this->hasReadHeader()) {
            $result = CURLE_OK;
        }

        $this->code = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE) ?: null;
        $this->error = $result !== CURLE_OK ? curl_strerror($result) : null;
        $this->curl = null;

        return $this;
    }
}
