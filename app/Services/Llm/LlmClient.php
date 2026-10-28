<?php

namespace App\Services\Llm;

interface LlmClient
{
    /** @param list<string> $comments */
    public function nameTheme(array $comments): string;
}
