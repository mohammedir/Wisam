<?php

namespace App\Services;

/** سبب مفهوم لتعذر رفع عملية، مع خيارات للمستخدم إن وُجدت. */
class SyncFailed extends \RuntimeException
{
    public function __construct(string $message, public array $extra = [])
    {
        parent::__construct($message);
    }
}
