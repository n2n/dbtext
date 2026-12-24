<?php
namespace dbtext;

use dbtext\model\BasicDbtextCollection;
use dbtext\model\DbtextService;
use dbtext\storage\GroupData;
use n2n\impl\web\ui\view\html\HtmlView;
use n2n\l10n\N2nLocale;
use n2n\web\ui\Raw;
use n2n\web\ui\SimpleBuildContext;
use PHPUnit\Framework\TestCase;

class DbtextHtmlBuilderTest extends TestCase {
	private DbtextHtmlBuilder $builder;

	protected function setUp(): void {
		$locale = new N2nLocale('en');
		$collection = new BasicDbtextCollection(new GroupData('test', [
			GroupData::TEXTS_KEY => [
				'intro' => ['en' => '<strong>{name}</strong> [link]'],
				'price' => ['en' => '<em>%s</em> %.2f']
			]
		]), $locale);

		$service = $this->createPartialMock(DbtextService::class, ['tc']);
		$service->method('tc')->willReturn($collection);
		$view = $this->createStub(HtmlView::class);
		$view->method('lookup')->willReturn($service);
		$view->method('getContentsBuildContext')->willReturn(new SimpleBuildContext());
		$this->builder = new DbtextHtmlBuilder($view, ['test'], [$locale]);
	}

	public function testEscapesArgumentsAndPreservesTemplateAndComponents(): void {
		$result = $this->builder->getT('intro', ['name' => '><textarea> & "Ä"'], ['link' => new Raw('<b>OK</b>')]);
		$this->assertSame('<strong>&gt;&lt;textarea&gt; &amp; &quot;Ä&quot;</strong> <b>OK</b>', (string) $result);
	}

	public function testArgumentCannotIntroduceMorePlaceholders(): void {
		$result = $this->builder->getT('intro', ['name' => '{other} [link]', 'other' => 'changed'], ['link' => 'A & B']);
		$this->assertSame('<strong>{other} [link]</strong> A & B', html_entity_decode((string) $result));
	}

	public function testEscapesStringableArgumentsAndKeepsNumericFormatting(): void {
		$result = $this->builder->getTf('price', [new Raw('<item>'), 12.5]);
		$this->assertSame('<em>&lt;item&gt;</em> 12.50', (string) $result);
	}

	public function testMissingTranslationAlsoEscapesArguments(): void {
		$result = $this->builder->getT('missing_name_text', ['name' => '<item>']);
		$this->assertStringContainsString('&lt;item&gt;', (string) $result);
	}
}
