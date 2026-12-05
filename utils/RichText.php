<?php
declare(strict_types=1);
final class RichText {
    public static function render(string $html): string {
        // Escape everything, then restore only exact, attribute-free formatting tags.
        $safe=htmlspecialchars($html,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        return preg_replace_callback('~&lt;(/?)(b|strong|i|em|u|p|br|ul|ol|li|div)\s*/?&gt;~i',static fn($m)=>'<'.$m[1].strtolower($m[2]).'>',$safe);
    }
}
