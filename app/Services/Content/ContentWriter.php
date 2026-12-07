<?php

namespace App\Services\Content;

interface ContentWriter
{
    public function name(): string;

    /**
     * @param  array  $brief  See ContentGenerator::brief()
     * @return array{summary:string,content:string,seo_title:string,seo_description:string,focus_keyword:string,image_alt:string,tags:array<int,string>}
     */
    public function write(array $brief): array;
}
