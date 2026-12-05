<ul class="pagination mb-3">
    <?= $this->Paginator->prev($this->Icon->svg('chevron-left', 'cs-icon fs-7'), ['escape' => false]) ?>
    <?= $this->Paginator->next($this->Icon->svg('chevron-right', 'cs-icon fs-7'), ['escape' => false]) ?>
</ul>
