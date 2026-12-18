<?php
declare(strict_types=1);
namespace App\Core;

abstract class Controller
{
    public function __construct(protected Request $request) {}

    protected function view(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $state = Session::pullOld();
        $data += ['old' => $state['old'], 'errors' => $state['errors'], 'request' => $this->request];
        echo View::render($view, $data, $layout);
    }

    protected function redirect(string $path): never { Response::redirect($path); }
    protected function json(mixed $d, int $s = 200): never { Response::json($d, $s); }

    /** Validate input; on failure flash old input + errors and redirect back (or JSON 422 for AJAX). */
    protected function validate(array $rules, array $input, string $backTo): array
    {
        $errors = Validator::run($input, $rules);
        if ($errors) {
            if ($this->request->isAjax()) {
                Response::json(['ok' => false, 'errors' => $errors], 422);
            }
            Session::flashInput($input, $errors);
            Session::flash('danger', __('errors.fix_form'));
            Response::redirect($backTo);
        }
        return $input;
    }

    protected function page(): int { return max(1, (int) $this->request->query('page', 1)); }
}
