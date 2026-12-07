<?php
declare(strict_types=1);

namespace CakeStart\Controller\Admin;

use Cake\Core\Configure;
use Cake\Http\Response;
use Cake\Log\Log;
use CakeStart\Service\SitemapService;
use CakeStart\Service\SitemapStatusService;

class ToolsController extends AppController
{
    public function sitemap(): void
    {
        $this->request->allowMethod(['get', 'head']);
        $this->set('status', (new SitemapStatusService())->read(WWW_ROOT));
    }

    public function generateSitemap(): Response
    {
        $this->request->allowMethod(['post']);

        if (!Configure::read('App.fullBaseUrl')) {
            $this->Flash->error(__('Set App.fullBaseUrl before generating the sitemap.'));
            return $this->redirect(['action' => 'sitemap']);
        }

        try {
            $result = (new SitemapService())->generate(basePath: (string)$this->request->getAttribute('base', ''));
            $this->Flash->success(__('Sitemap generated: {0} URLs, {1} XML files.', $result['urls'], $result['files']));
        } catch (\Throwable $e) {
            Log::error('Sitemap generation failed: ' . $e->getMessage());
            $this->Flash->error(__('The sitemap could not be generated. Check the application logs.'));
        }

        return $this->redirect(['action' => 'sitemap']);
    }
}
