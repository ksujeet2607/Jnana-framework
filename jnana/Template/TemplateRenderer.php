<?php

namespace Jnana\Template;


final class TemplateRenderer
{
    public function __construct(
        private TemplateCompiler $compiler,
        private TemplateCache $cache
    ) {}

    public function render(string $view, array $data = []): string
    {

        $context = new TemplateContext($data);

        $compiled = $this->cache->get(
            $view,
            function () use ($view, $context) {
                $code = file_get_contents($view);
                $compiled = $this->compiler->compile($code, $context);

                return [$compiled, $this->compiler->dependencies()];
            }
        );
        return $this->evaluate($compiled, $context->data());
    }

    private function evaluate(string $__template, array $data): string
    {
        extract($data, EXTR_SKIP);
        $__level = ob_get_level();
        ob_start();
        try {
            include $__template;
            return (string) ob_get_clean();
        } catch (\Throwable $__error) {
            // A page that failed halfway must not be shown above the error page.
            while (ob_get_level() > $__level) {
                ob_end_clean();
            }
            throw $__error;
        }
    }
}
