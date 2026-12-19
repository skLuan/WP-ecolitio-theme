<?php
/**
 * Custom Single Product Image with:
 * - custom thumbs column
 * - instant variable product color image switching & preloading (with or without gallery thumbs)
 * - active thumb sync
 * - custom lightbox synced with active variation
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_gallery_image_html' ) ) {
	return;
}

global $product;

$product_id        = $product->get_id();
$post_thumbnail_id = $product->get_image_id();
$gallery_ids       = $product->get_gallery_image_ids();

$image_ids = array();

if ( $post_thumbnail_id ) {
	$image_ids[] = $post_thumbnail_id;
}

if ( ! empty( $gallery_ids ) ) {
	$image_ids = array_merge( $image_ids, $gallery_ids );
}

$image_ids = array_values( array_unique( array_filter( $image_ids ) ) );

$columns = apply_filters( 'woocommerce_product_thumbnails_columns', 4 );

$has_gallery_thumbs = ! empty( $gallery_ids ) && count( $image_ids ) > 1;

$wrapper_classes = apply_filters(
	'woocommerce_single_product_image_gallery_classes',
	array(
		'woocommerce-product-gallery',
		'woocommerce-product-gallery--' . ( $post_thumbnail_id ? 'with-images' : 'without-images' ),
		'woocommerce-product-gallery--columns-' . absint( $columns ),
		'images',
		'custom-product-gallery',
		$has_gallery_thumbs ? 'has-gallery-thumbs' : 'no-gallery-thumbs',
	)
);

$main_image_id = $post_thumbnail_id ? $post_thumbnail_id : 0;

if ( $main_image_id ) {
	$main_full   = wp_get_attachment_image_url( $main_image_id, 'full' );
	$main_large  = wp_get_attachment_image_url( $main_image_id, 'woocommerce_single' );
	$main_srcset = wp_get_attachment_image_srcset( $main_image_id, 'woocommerce_single' );
	$main_sizes  = wp_get_attachment_image_sizes( $main_image_id, 'woocommerce_single' );
	$main_alt    = get_post_meta( $main_image_id, '_wp_attachment_image_alt', true );

	if ( ! $main_alt ) {
		$main_alt = get_the_title( $product_id );
	}
} else {
	$main_full   = wc_placeholder_img_src( 'full' );
	$main_large  = wc_placeholder_img_src( 'woocommerce_single' );
	$main_srcset = '';
	$main_sizes  = '';
	$main_alt    = esc_html__( 'Awaiting product image', 'woocommerce' );
}
?>
<style id="eco-custom-gallery-swap-css">
.custom-product-gallery__main {
	position: relative;
}
.custom-product-gallery__main-image {
	transition: opacity 0.16s ease !important;
}
.custom-product-gallery__main.is-loading-var .custom-product-gallery__main-image {
	opacity: 0.42 !important;
}
.custom-product-gallery__main.is-loading-var::after {
	content: "";
	position: absolute;
	top: 50%;
	left: 50%;
	width: 34px;
	height: 34px;
	margin: -17px 0 0 -17px;
	border: 3px solid rgba(15, 23, 42, 0.16);
	border-top-color: #0F172A;
	border-radius: 50%;
	animation: ecoGalSpin 0.65s linear infinite;
	pointer-events: none;
	z-index: 6;
}
@keyframes ecoGalSpin {
	to { transform: rotate(360deg); }
}
</style>
<div
	class="<?php echo esc_attr( implode( ' ', array_map( 'sanitize_html_class', $wrapper_classes ) ) ); ?>"
	data-columns="<?php echo esc_attr( $columns ); ?>"
	data-product-id="<?php echo esc_attr( $product_id ); ?>"
>
	<div class="custom-product-gallery__inner">

		<?php if ( ! empty( $gallery_ids ) && count( $image_ids ) > 1 ) : ?>
			<div class="custom-product-gallery__thumbs" role="tablist" aria-label="<?php esc_attr_e( 'Product image thumbnails', 'yourtheme' ); ?>">
				<?php foreach ( $image_ids as $index => $image_id ) :
					$thumb_src  = wp_get_attachment_image_url( $image_id, 'woocommerce_gallery_thumbnail' );
					$full_src   = wp_get_attachment_image_url( $image_id, 'full' );
					$single_src = wp_get_attachment_image_url( $image_id, 'woocommerce_single' );
					$srcset     = wp_get_attachment_image_srcset( $image_id, 'woocommerce_single' );
					$sizes      = wp_get_attachment_image_sizes( $image_id, 'woocommerce_single' );
					$alt        = get_post_meta( $image_id, '_wp_attachment_image_alt', true );

					if ( ! $alt ) {
						$alt = get_the_title( $product_id );
					}
					?>
					<button
						type="button"
						class="custom-product-gallery__thumb <?php echo 0 === $index ? 'is-active' : ''; ?>"
						data-image-id="<?php echo esc_attr( $image_id ); ?>"
						data-thumb-image="<?php echo esc_url( $thumb_src ); ?>"
						data-main-image="<?php echo esc_url( $single_src ); ?>"
						data-full-image="<?php echo esc_url( $full_src ); ?>"
						data-image-srcset="<?php echo esc_attr( $srcset ); ?>"
						data-image-sizes="<?php echo esc_attr( $sizes ); ?>"
						data-image-alt="<?php echo esc_attr( $alt ); ?>"
						role="tab"
						aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'View image %d', 'yourtheme' ), $index + 1 ) ); ?>"
					>
						<img
							src="<?php echo esc_url( $thumb_src ); ?>"
							alt="<?php echo esc_attr( $alt ); ?>"
							loading="lazy"
						/>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="custom-product-gallery__main">
			<button
				type="button"
				class="custom-product-gallery__main-trigger"
				data-lightbox-open
				aria-label="<?php esc_attr_e( 'Open product image gallery', 'yourtheme' ); ?>"
			>
				<img
					id="custom-main-product-image-<?php echo esc_attr( $product_id ); ?>"
					class="custom-product-gallery__main-image wp-post-image"
					src="<?php echo esc_url( $main_large ); ?>"
					alt="<?php echo esc_attr( $main_alt ); ?>"
					data-current-image-id="<?php echo esc_attr( $main_image_id ); ?>"
					data-default-image-id="<?php echo esc_attr( $main_image_id ); ?>"
					data-default-main-image="<?php echo esc_url( $main_large ); ?>"
					data-default-full-image="<?php echo esc_url( $main_full ); ?>"
					data-default-image-alt="<?php echo esc_attr( $main_alt ); ?>"
					data-default-image-srcset="<?php echo esc_attr( $main_srcset ); ?>"
					data-default-image-sizes="<?php echo esc_attr( $main_sizes ); ?>"
					<?php if ( $main_srcset ) : ?>
						srcset="<?php echo esc_attr( $main_srcset ); ?>"
					<?php endif; ?>
					<?php if ( $main_sizes ) : ?>
						sizes="<?php echo esc_attr( $main_sizes ); ?>"
					<?php endif; ?>
				/>
			</button>
		</div>

	</div>

	<div class="custom-product-lightbox" hidden>
		<div class="custom-product-lightbox__backdrop" data-lightbox-close></div>

		<div class="custom-product-lightbox__dialog" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Product image gallery', 'yourtheme' ); ?>">
			<button type="button" class="custom-product-lightbox__close" data-lightbox-close aria-label="<?php esc_attr_e( 'Close gallery', 'yourtheme' ); ?>">
				<span aria-hidden="true">&times;</span>
			</button>

			<button type="button" class="custom-product-lightbox__nav custom-product-lightbox__nav--prev" data-lightbox-prev aria-label="<?php esc_attr_e( 'Previous image', 'yourtheme' ); ?>">
				<span aria-hidden="true">&#10094;</span>
			</button>

			<div class="custom-product-lightbox__content">
				<img class="custom-product-lightbox__image" src="" alt="" />
			</div>

			<button type="button" class="custom-product-lightbox__nav custom-product-lightbox__nav--next" data-lightbox-next aria-label="<?php esc_attr_e( 'Next image', 'yourtheme' ); ?>">
				<span aria-hidden="true">&#10095;</span>
			</button>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	const galleries = document.querySelectorAll('.custom-product-gallery');

	galleries.forEach(function (gallery) {
		const mainWrap = gallery.querySelector('.custom-product-gallery__main');
		const mainImage = gallery.querySelector('.custom-product-gallery__main-image');
		const mainTrigger = gallery.querySelector('.custom-product-gallery__main-trigger');
		const thumbs = Array.from(gallery.querySelectorAll('.custom-product-gallery__thumb'));
		const lightbox = gallery.querySelector('.custom-product-lightbox');
		const lightboxImage = gallery.querySelector('.custom-product-lightbox__image');
		const closeButtons = gallery.querySelectorAll('[data-lightbox-close]');
		const prevButton = gallery.querySelector('[data-lightbox-prev]');
		const nextButton = gallery.querySelector('[data-lightbox-next]');
		const variationForm = document.querySelector('form.variations_form');

		if (!mainImage) {
			return;
		}

		const defaultState = {
			imageId: mainImage.dataset.defaultImageId || '',
			main: mainImage.dataset.defaultMainImage || mainImage.getAttribute('src') || '',
			full: mainImage.dataset.defaultFullImage || mainImage.getAttribute('src') || '',
			alt: mainImage.dataset.defaultImageAlt || mainImage.getAttribute('alt') || ''
		};

		let currentState = Object.assign({}, defaultState);
		let currentIndex = thumbs.length ? Math.max(0, thumbs.findIndex(function (thumb) {
			return thumb.classList.contains('is-active');
		})) : -1;
		let swapToken = 0;
		const preloadedMap = {};

		function preloadUrl(url) {
			if (!url || preloadedMap[url]) {
				return;
			}
			preloadedMap[url] = 'loading';
			const img = new Image();
			img.decoding = 'async';
			img.onload = function () {
				preloadedMap[url] = 'ready';
			};
			img.onerror = function () {
				preloadedMap[url] = 'error';
			};
			img.src = url;
		}

		function setActiveThumbByIndex(index, shouldScroll) {
			thumbs.forEach(function (thumb, i) {
				const active = i === index;
				thumb.classList.toggle('is-active', active);
				thumb.setAttribute('aria-selected', active ? 'true' : 'false');
			});

			currentIndex = index;
			if (shouldScroll && index >= 0 && thumbs[index] && thumbs[index].scrollIntoView) {
				try {
					thumbs[index].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
				} catch (err) {}
			}
		}

		function setMainImage(data) {
			if (!data || (!data.main && !data.full)) {
				return;
			}

			const targetUrl = data.main || data.full;
			const targetAlt = data.alt || '';
			const myToken = ++swapToken;

			currentState = {
				imageId: data.imageId || '',
				main: targetUrl,
				full: data.full || targetUrl,
				alt: targetAlt
			};

			// Remove stale srcset/sizes FIRST so browser NEVER aborts or double-fetches a different size
			mainImage.removeAttribute('srcset');
			mainImage.removeAttribute('sizes');
			mainImage.alt = targetAlt;
			if (data.imageId) {
				mainImage.dataset.currentImageId = String(data.imageId);
			}

			if (preloadedMap[targetUrl] === 'ready' || mainImage.getAttribute('src') === targetUrl) {
				if (mainWrap) mainWrap.classList.remove('is-loading-var');
				mainImage.src = targetUrl;
				return;
			}

			if (mainWrap) mainWrap.classList.add('is-loading-var');

			const loader = new Image();
			loader.decoding = 'async';
			loader.onload = function () {
				preloadedMap[targetUrl] = 'ready';
				if (myToken !== swapToken) {
					return;
				}
				mainImage.removeAttribute('srcset');
				mainImage.removeAttribute('sizes');
				mainImage.src = targetUrl;
				if (mainWrap) mainWrap.classList.remove('is-loading-var');
			};
			loader.onerror = function () {
				if (myToken !== swapToken) {
					return;
				}
				mainImage.removeAttribute('srcset');
				mainImage.removeAttribute('sizes');
				mainImage.src = data.full || targetUrl;
				if (mainWrap) mainWrap.classList.remove('is-loading-var');
			};
			loader.src = targetUrl;
		}

		function getThumbData(thumb) {
			return {
				imageId: thumb.getAttribute('data-image-id') || '',
				main: thumb.getAttribute('data-main-image') || '',
				full: thumb.getAttribute('data-full-image') || '',
				alt: thumb.getAttribute('data-image-alt') || ''
			};
		}

		function openLightbox(index) {
			if (!lightbox || !lightboxImage) {
				return;
			}

			if (lightbox.parentElement !== document.body) {
				document.body.appendChild(lightbox);
			}

			let data = currentState;
			if (index >= 0 && thumbs[index]) {
				const tData = getThumbData(thumbs[index]);
				if (!currentState.imageId || String(tData.imageId) === String(currentState.imageId)) {
					data = tData;
				}
				currentIndex = index;
			}

			lightboxImage.src = data.full || data.main;
			lightboxImage.alt = data.alt || '';
			if (prevButton) prevButton.style.display = thumbs.length > 1 ? '' : 'none';
			if (nextButton) nextButton.style.display = thumbs.length > 1 ? '' : 'none';
			lightbox.hidden = false;
			document.body.classList.add('custom-lightbox-open');
		}

		function closeLightbox() {
			if (!lightbox) {
				return;
			}

			lightbox.hidden = true;
			lightboxImage.src = '';
			lightboxImage.alt = '';
			document.body.classList.remove('custom-lightbox-open');
		}

		function navigateLightbox(direction) {
			if (!thumbs.length) {
				return;
			}

			const base = currentIndex >= 0 ? currentIndex : 0;
			currentIndex = (base + direction + thumbs.length) % thumbs.length;
			const data = getThumbData(thumbs[currentIndex]);
			lightboxImage.src = data.full || data.main;
			lightboxImage.alt = data.alt || '';
		}

		thumbs.forEach(function (thumb, index) {
			thumb.addEventListener('click', function () {
				const data = getThumbData(this);
				setMainImage(data);
				setActiveThumbByIndex(index, false);
			});
		});

		if (mainTrigger) {
			mainTrigger.addEventListener('click', function () {
				const activeIndex = thumbs.findIndex(function (thumb) {
					return thumb.classList.contains('is-active');
				});
				openLightbox(activeIndex);
			});
		}

		closeButtons.forEach(function (button) {
			button.addEventListener('click', closeLightbox);
		});

		if (prevButton) {
			prevButton.addEventListener('click', function () {
				navigateLightbox(-1);
			});
		}

		if (nextButton) {
			nextButton.addEventListener('click', function () {
				navigateLightbox(1);
			});
		}

		document.addEventListener('keydown', function (event) {
			if (!lightbox || lightbox.hidden) {
				return;
			}

			if (event.key === 'Escape') {
				closeLightbox();
			}

			if (event.key === 'ArrowLeft') {
				navigateLightbox(-1);
			}

			if (event.key === 'ArrowRight') {
				navigateLightbox(1);
			}
		});

		// Preload all variation images + gallery images right after initial paint for instant color swaps
		function preloadAllVariationImages() {
			if (defaultState.main) {
				preloadedMap[defaultState.main] = 'ready';
			}
			if (variationForm) {
				try {
					const raw = variationForm.getAttribute('data-product_variations');
					const vars = raw ? JSON.parse(raw) : [];
					if (Array.isArray(vars)) {
						vars.forEach(function (v) {
							if (v && v.image) {
								const u = v.image.src || v.image.full_src || '';
								if (u) preloadUrl(u);
							}
						});
					}
				} catch (err) {}
			}
			thumbs.forEach(function (thumb) {
				const u = thumb.getAttribute('data-main-image') || '';
				if (u) preloadUrl(u);
			});
		}
		setTimeout(preloadAllVariationImages, 80);

		if (window.jQuery && variationForm) {
			const $form = window.jQuery(variationForm);

			function applyVariationImage(variation) {
				if (!variation || !variation.image) {
					return;
				}

				const variationImageId = String(variation.image_id || variation.image.id || '');
				const data = {
					imageId: variationImageId,
					main: variation.image.src || variation.image.full_src || defaultState.main,
					full: variation.image.full_src || variation.image.src || defaultState.full,
					alt: variation.image.alt || defaultState.alt
				};

				setMainImage(data);

				// Ensure WooCommerce's native wc_variations_image_update cannot re-inject a conflicting srcset
				setTimeout(function () {
					if (currentState.main === data.main) {
						mainImage.removeAttribute('srcset');
						mainImage.removeAttribute('sizes');
						if (preloadedMap[data.main] === 'ready' && mainImage.getAttribute('src') !== data.main) {
							mainImage.src = data.main;
						}
					}
				}, 20);

				if (thumbs.length) {
					const matchedIndex = thumbs.findIndex(function (thumb) {
						return String(thumb.getAttribute('data-image-id')) === variationImageId;
					});

					if (matchedIndex >= 0) {
						setActiveThumbByIndex(matchedIndex, true);
					} else {
						setActiveThumbByIndex(-1, false);
					}
				}
			}

			function restoreDefaultImage() {
				setMainImage(defaultState);
				if (thumbs.length) {
					const defaultIndex = thumbs.findIndex(function (thumb) {
						return String(thumb.getAttribute('data-image-id')) === String(defaultState.imageId);
					});
					if (defaultIndex >= 0) {
						setActiveThumbByIndex(defaultIndex, false);
					}
				}
			}

			$form.on('show_variation', function (event, variation) {
				applyVariationImage(variation);
			});

			$form.on('found_variation', function (event, variation) {
				applyVariationImage(variation);
			});

			$form.on('hide_variation reset_data', function () {
				restoreDefaultImage();
			});
		}
	});
});
</script>
