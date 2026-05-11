<?php

if (!function_exists('antigravity')) {
    function antigravity($viewPath, $data = []) {
        $path = base_path('resources/js/Pages/' . $viewPath . '.ag');
        if (!file_exists($path)) return "File .ag tidak ditemukan di: " . $path;
        
        $content = file_get_contents($path);
        preg_match('/<template[^>]*>(.*)<\/template>/is', $content, $matches);
        $template = $matches[1] ?? $content;

        if (strpos($content, 'layout="MainLayout"') !== false) {
            $layoutPath = base_path('resources/js/Layouts/MainLayout.ag');
            if (file_exists($layoutPath)) {
                $lContent = file_get_contents($layoutPath);
                preg_match('/<template[^>]*>(.*)<\/template>/is', $lContent, $lMatches);
                $template = str_replace('<slot />', $template, $lMatches[1] ?? '');
            }
        }
        
        $csrfToken = csrf_token();
        $template = str_replace('__CSRF_TOKEN__', $csrfToken, $template);

        $errorsArr = session('errors') ? session('errors')->getBags() : [];
        $defaultErrors = isset($errorsArr['default']) ? $errorsArr['default']->getMessages() : [];
        $flatErrors = [];
        foreach ($defaultErrors as $key => $msgs) { $flatErrors[$key] = $msgs[0]; }
        
        $jsonErrors = json_encode((object) $flatErrors);
        $jsonOldInput = json_encode((object) (session()->getOldInput() ?? []));
        $data['status'] = session('status') ?? null;
        $jsonProps = json_encode((object) $data);
        $jsonUser = json_encode((object) (auth()->user() ? auth()->user()->toArray() : []));

        return response(<<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="$csrfToken">
    <title>V-STUDENT</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>
    <style>[v-cloak] { display: none; }</style>
</head>
<body class="bg-[#F8FAFC]">
    <div id="app" v-cloak>$template</div>
    <script>
        const { createApp } = Vue;
        createApp({
            data() {
                return { 
                    ...($jsonProps), 
                    auth: { user: $jsonUser }, 
                    errors: $jsonErrors,
                    oldInput: $jsonOldInput,
                    csrfToken: '$csrfToken'
                };
            }
        }).mount('#app');
    </script>
</body>
</html>
HTML);
    }
}
