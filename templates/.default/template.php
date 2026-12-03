<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="news-list">

    <?php foreach ($arResult['ITEMS'] as $iblockId => $items): ?>

        <div class="news-list__group">

            <h2>
                <?= htmlspecialcharsbx(
                    $arResult['IBLOCKS'][$iblockId]['NAME']
                ); ?>
            </h2>

            <?php foreach ($items as $item): ?>

                <?php 
                // Уникальный идентификатор элемента (id-инфоблока + id-элемента)
                $editAreaId = $item['IBLOCK_ID'] . '_' . $item['ID'];

                // редактирование
                if (!empty($item['EDIT_LINK'])) {
                    $this->AddEditAction(
                        $editAreaId,
                        $item['EDIT_LINK'],
                        CIBlock::GetArrayByID(
                            $item['IBLOCK_ID'],
                            'ELEMENT_EDIT'
                        )
                    );
                }

                //  удаление
                if (!empty($item['DELETE_LINK'])) {
                    $this->AddDeleteAction(
                        $editAreaId,
                        $item['DELETE_LINK'],
                        CIBlock::GetArrayByID(
                            $item['IBLOCK_ID'],
                            'ELEMENT_DELETE'
                        ),
                        [
                            'CONFIRM' => 'Удалить этот элемент!?'
                        ]
                    );
                }
                ?>

                <div class="news-list__item" id="<?= $this->GetEditAreaId($editAreaId) ?>">

                    <h3>
                        <?= htmlspecialcharsbx($item['NAME']); ?>
                    </h3>

                    <?php if (!empty($item['ACTIVE_FROM'])): ?>

                        <div class="news-list__date">
                            <?= htmlspecialcharsbx($item['ACTIVE_FROM']); ?>
                        </div>

                    <?php endif; ?>

					<div class="content">
                        <?php if (
                            !empty($item['PREVIEW_PICTURE']) &&
                            !empty($item['DETAIL_PAGE_URL'])
                        ): ?>
                            <div class="news-item__picture">
                                <a href="<?= htmlspecialcharsbx($item['DETAIL_PAGE_URL']) ?>">
                                    <img
                                        src="<?= htmlspecialcharsbx($item['PREVIEW_PICTURE']['SRC']) ?>"
                                        width="<?= (int)$item['PREVIEW_PICTURE']['WIDTH'] ?>"
                                        height="<?= (int)$item['PREVIEW_PICTURE']['HEIGHT'] ?>"
                                        alt="<?= htmlspecialcharsbx($item['PREVIEW_PICTURE']['ALT']) ?>"
                                        title="<?= htmlspecialcharsbx($item['PREVIEW_PICTURE']['TITLE']) ?>"
                                    >
                                </a>
                            </div>
                        <?php endif; ?>

						<?php if (!empty($item['PREVIEW_TEXT'])): ?>

							<div class="news-list__text">
								<?= $item['PREVIEW_TEXT']; ?>
							</div>

						<?php endif; ?>
					</div>	

                    <div class="news-list__info">
                        Инфоблок ID: <?= (int)$iblockId; ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endforeach; ?>
</div>