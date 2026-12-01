<?php
namespace dbtext\model;

use dbtext\storage\DbtextCollectionManager;
use n2n\context\RequestScoped;
use n2n\l10n\N2nLocale;
use n2n\core\container\N2nContext;
use n2n\l10n\TextCollection;
use n2n\util\StringUtils;
use dbtext\storage\GroupData;

class DbtextService implements RequestScoped {
	/**
	 * @var GroupData[]
	 */
	private array $groupDatas;
	/**
	 * @var DbtextCollectionManager $tcm
	 */
	private $tcm;
	/**
	 *
	 * @var N2nContext
	 */
	private $n2nContext;

	private function _init(DbtextCollectionManager $tcm, N2nContext $n2nContext) {
		$this->tcm = $tcm;
		$this->n2nContext = $n2nContext;
	}

	/**
	 * Uses {@see DbtextCollection dbtextCollections} to translate a textblock.
	 *
	 * @see DbtextCollection::t()
	 * @param string|string[] $ns
	 * @param string $key
	 * @param array|null $args
	 * @param N2nLocale[] ...$n2nLocales
	 * @return string
	 */
	public function t(string|array $ns, string $key, ?array $args = null, N2nLocale ...$n2nLocales): string {
		if (empty($n2nLocales)) {
			$n2nLocales[] = $this->n2nContext->getN2nLocale();
		}

		return $this->tc($ns, ...$n2nLocales)->t($key, $args, ...$n2nLocales);
	}

	/**
	 * Uses {@see DbtextCollection dbtextCollections} to translate a textblock.
	 *
	 * @see DbtextCollection::tf()
	 * @param string|string[] $ns
	 * @param string $key
	 * @param array|null $args
	 * @param N2nLocale[] ...$n2nLocale
	 * @return string
	 */
	public function tf(string|array $ns, string $key, ?array $args = null, N2nLocale ...$n2nLocales): string {
		return $this->tc($ns, ...$n2nLocales)->tf($key, $args, ...$n2nLocales);
	}

	/**
	 * Returns fitting {@see TextCollection}
	 *
	 * @param string|string[] $ns
	 * @return DbtextCollection
	 */
	public function tc(string|array $ns, N2nLocale ...$n2nLocales): DbtextCollection {
		if (empty($n2nLocales)) {
			$n2nLocales[] = $this->n2nContext->getN2nLocale();
		}

		if (!is_array($ns)) {
			return $this->getOrCreateBasicDbCollection($ns, ...$n2nLocales);
		} elseif (count($ns) === 1) {
			return $this->getOrCreateBasicDbCollection(reset($ns), ...$n2nLocales);
		}

		$dbtextCollections = array();
		foreach ($ns as $namespace) {
			$dbtextCollections[] = $this->getOrCreateBasicDbCollection($namespace, ...$n2nLocales);
		}

		return new GroupedDbtextCollection($dbtextCollections, $n2nLocales);
	}

	/**
	 * Clears dbtext cache
	 *
	 * @param string $namespace Clears whole cache if no namespace provided.
	 */
	public function clearCache(?string $namespace = null) {
		$this->tcm->clearCache($namespace);
	}

	private function getOrCreateBasicDbCollection(string $namespace, N2nLocale ...$n2nLocale): BasicDbtextCollection {
		if (!isset($this->groupDatas[$namespace])) {
			$this->groupDatas[$namespace] = $this->tcm->getGroupData($namespace);
		}

		return new BasicDbtextCollection($this->groupDatas[$namespace], ...$n2nLocale);
	}

	/**
	 * Replaces underscores with whitespaces and adds placeholders if args are in string key.
	 * num_pages_txt ['num' => '{num}'] = {num} Pages
	 *
	 * @param string $key
	 * @param array $args|null
	 * @return string
	 */
	public static function prettyKey(string $key, ?array $args = null): string {
		$text = ' ' . StringUtils::pretty(TextCollection::implode($key)) . ' ';
		if ($args === null) return $text;

		foreach ($args as $argKey => $argValue) {
			$text = preg_replace('/(\s)' . preg_quote(StringUtils::pretty($argKey)) . '(\s)/', ' ' . $argValue . ' ', $text);
		}

		$text = trim($text);

		return TextCollection::fillArgs($text, $args);
	}
}
