<?php 

final readonly class WorkLink
{
    public function __construct(
        public string $label,
        public string $url,
    ) {}
}
