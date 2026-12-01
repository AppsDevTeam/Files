<?php

declare(strict_types=1);

namespace ADT\Files\Tests\Fixtures;

/**
 * Uzivatelsky wrapper protokolu file, ktery vse jen preda nativnimu - jako dg/bypass-finals v testech projektu.
 * Stream pres nej ma wrapper_type user-space a fsync() na nem PHP odmitne.
 */
final class PassThroughFileWrapper
{
	/** @var resource|null */
	public $context;

	/** @var resource|null */
	private $handle;

	public static function register(): void
	{
		stream_wrapper_unregister('file');
		stream_wrapper_register('file', self::class);
	}

	public static function unregister(): void
	{
		stream_wrapper_restore('file');
	}

	public function stream_open(string $path, string $mode): bool
	{
		$this->handle = self::native(fn () => fopen($path, $mode));
		return $this->handle !== false;
	}

	public function stream_read(int $count): string|false
	{
		return fread($this->handle, $count);
	}

	public function stream_write(string $data): int|false
	{
		return fwrite($this->handle, $data);
	}

	public function stream_flush(): bool
	{
		return fflush($this->handle);
	}

	public function stream_eof(): bool
	{
		return feof($this->handle);
	}

	public function stream_close(): void
	{
		fclose($this->handle);
	}

	/** @return array<int|string, int>|false */
	public function stream_stat(): array|false
	{
		return fstat($this->handle);
	}

	public function stream_set_option(int $option, int $arg1, ?int $arg2): bool
	{
		return false;
	}

	/** @return array<int|string, int>|false */
	public function url_stat(string $path, int $flags): array|false
	{
		return self::native(fn () => ($flags & STREAM_URL_STAT_QUIET) ? @stat($path) : stat($path));
	}

	public function mkdir(string $path, int $mode, int $options): bool
	{
		return self::native(fn () => mkdir($path, $mode, (bool) ($options & STREAM_MKDIR_RECURSIVE)));
	}

	public function rename(string $from, string $to): bool
	{
		return self::native(fn () => rename($from, $to));
	}

	public function unlink(string $path): bool
	{
		return self::native(fn () => unlink($path));
	}

	public function stream_metadata(string $path, int $option, mixed $value): bool
	{
		return self::native(fn () => match ($option) {
			STREAM_META_ACCESS => chmod($path, $value),
			STREAM_META_TOUCH => touch($path),
			default => false,
		});
	}

	private static function native(callable $operation): mixed
	{
		stream_wrapper_restore('file');
		try {
			return $operation();
		} finally {
			stream_wrapper_unregister('file');
			stream_wrapper_register('file', self::class);
		}
	}
}
