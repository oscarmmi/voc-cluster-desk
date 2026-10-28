<?php

namespace App\Services\Llm;

class FakeLlmClient implements LlmClient
{
    /** @param list<string> $comments */
    public function nameTheme(array $comments): string
    {
        $text = strtolower(implode(' ', $comments));
        foreach ([
            'shipping' => ['shipping', 'delivery', 'package', 'tracking', 'arrived', 'late', 'parcel'],
            'billing' => ['billing', 'charge', 'charged', 'refund', 'invoice', 'payment', 'price'],
            'product quality' => ['quality', 'broken', 'damaged', 'defect', 'crack', 'stopped', 'product'],
        ] as $label => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    return ucfirst($label);
                }
            }
        }

        return 'General customer feedback';
    }
}
