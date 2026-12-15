<?php
declare(strict_types=1);
namespace GlpiPlugin\Demandas;

final class WorkPackageDocumentationForm
{
    public static function render(int $ticket, int $wp = 0): void
    {
        WorkPackageDocumentation::access($ticket, $wp);
        echo <<<'STYLE'
<style>
.demandas-documentation{border:1px solid var(--tblr-border-color,#8884);border-radius:.5rem;padding:1.25rem;margin-top:1rem;background:var(--tblr-bg-surface,transparent);min-width:0;width:100%}.demandas-documentation .doc-markdown{min-height:360px;max-height:65vh;resize:vertical}.demandas-documentation .tox-tinymce{max-width:100%}.demandas-documentation .doc-status{margin-top:.75rem;margin-bottom:0}.demandas-documentation .doc-help{font-size:.875rem}
@media(max-width:575px){.demandas-documentation{padding:.75rem}}
</style>
STYLE;
        echo '<section class="demandas-documentation col-12" data-draft="" data-ticket="' . $ticket . '" data-wp="' . $wp . '" data-csrf="' . htmlspecialchars(\Session::getNewCSRFToken(), ENT_QUOTES) . '">';
        echo '<input type="hidden" name="doc_draft" value=""><h3 class="h4"><i class="ti ti-file-text me-2" aria-hidden="true"></i>' . ($wp ? '' : '3. ') . 'Documentação da Work Package</h3><p class="text-muted small">Escreva e confira a apresentação antes de salvar no OpenProject.</p>';
        if (!$wp) echo '<button type="button" class="btn btn-outline-primary doc-template mb-2" hidden>Carregar template do tipo selecionado</button>';
        echo '<div class="doc-workspace" hidden><details class="mb-3 doc-help"><summary class="text-muted">Ajuda: código, imagens e anexos</summary><p class="text-muted small mt-2">Use o editor visual ou Markdown. Insira código com seleção de linguagem; cole ou envie imagens e ajuste suas dimensões. Anexos: até 20 arquivos de 15 MB por edição, sujeitos também ao limite do OpenProject. Os uploads vão ao OpenProject; serão associados à WP ao salvar. A sessão do editor dura duas horas.</p></details>';
        echo '<div class="d-flex gap-2 flex-wrap align-items-center mb-2">';
        echo '<span class="badge bg-blue-lt doc-mode-label">Modo visual</span><button type="button" class="btn btn-sm btn-outline-secondary doc-mode">Editar Markdown</button></div>';
        echo '<textarea class="doc-rich form-control" aria-label="Documentação visual" rows="15"></textarea><textarea class="doc-markdown form-control font-monospace" aria-label="Documentação em Markdown" rows="18" hidden></textarea>';
        echo '<div class="my-3"><label class="form-label">Adicionar anexos<input class="form-control doc-files" type="file" multiple></label><ul class="doc-attachments"></ul></div></div><div class="doc-status alert alert-info" role="status" aria-live="polite">'.($wp ? 'Carregando documentação…' : 'Selecione projeto e tipo para carregar os campos e o template da nova WP.').'</div></section>';
    }
}
