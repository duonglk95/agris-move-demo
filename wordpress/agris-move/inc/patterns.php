<?php
/**
 * Ready-made layouts ("Mẫu bố cục AgriS") in the block inserter, so a post can be assembled without writing markup.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', function () {
	if ( ! function_exists( 'register_block_pattern' ) ) { return; }
	register_block_pattern_category( 'agris', array( 'label' => 'AgriS' ) );

	$p   = function ( $t ) { return '<!-- wp:paragraph --><p>' . $t . '</p><!-- /wp:paragraph -->'; };
	$h2  = function ( $t ) { return '<!-- wp:heading --><h2 class="wp-block-heading">' . $t . '</h2><!-- /wp:heading -->'; };
	$gal = function ( $cols ) {
		$c = $cols ? '{"columns":' . $cols . '} ' : '';
		$cls = $cols ? 'columns-' . $cols : 'columns-default';
		return '<!-- wp:gallery ' . $c . '--><figure class="wp-block-gallery has-nested-images ' . $cls . ' is-cropped"></figure><!-- /wp:gallery -->';
	};
	$col = function ( $big, $small ) {
		return '<!-- wp:column --><div class="wp-block-column"><!-- wp:heading {"textAlign":"center","level":3} --><h3 class="wp-block-heading has-text-align-center">' . $big . '</h3><!-- /wp:heading --><!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">' . $small . '</p><!-- /wp:paragraph --></div><!-- /wp:column -->';
	};

	$list = array(
		'tin-co-ban' => array( 'Bản tin: mở bài + 2 ảnh + kết', 'Đoạn mở đầu, hàng 2 ảnh, đoạn nội dung chính và đoạn chúc mừng.',
			$p( 'Đoạn mở đầu: ai, ở đâu, làm gì, vào lúc nào.' ) . $gal( 2 ) . $p( 'Nội dung chính: kết quả, con số, tinh thần AgriS Move Action thể hiện ra sao.' ) . $p( 'Lời chúc hoặc thông điệp khép lại bài viết.' ) ),
		'tin-nhieu-anh' => array( 'Bản tin: lưới 3 ảnh', 'Đoạn mở đầu và lưới 3 ảnh mỗi hàng, hợp với bài có nhiều ảnh hiện trường.',
			$p( 'Đoạn mở đầu của bài viết.' ) . $gal( 3 ) . $p( 'Đoạn nội dung tiếp theo.' ) ),
		'so-lieu' => array( 'Ba con số nổi bật', 'Ba cột, mỗi cột một con số lớn kèm mô tả ngắn.',
			'<!-- wp:columns --><div class="wp-block-columns">' . $col( '9.000', 'tấn mía ép mỗi ngày' ) . $col( '1,25 triệu', 'tấn mía trong niên độ' ) . $col( '26–27', 'niên độ vào vụ' ) . '</div><!-- /wp:columns -->' ),
		'trich-dan' => array( 'Trích dẫn nổi bật', 'Một câu nói của anh chị em AgriS-ers kèm người nói.',
			'<!-- wp:quote --><blockquote class="wp-block-quote"><!-- wp:paragraph --><p>Câu nói đáng nhớ của AgriS-er.</p><!-- /wp:paragraph --><cite>Họ tên, đơn vị</cite></blockquote><!-- /wp:quote -->' ),
		'hop-luu-y' => array( 'Hộp lưu ý nền mint', 'Khung nền xanh nhạt để nhấn một thông tin cần đọc kỹ.',
			'<!-- wp:group {"backgroundColor":"agris-mint","layout":{"type":"constrained"}} --><div class="wp-block-group has-agris-mint-background-color has-background">' . $h2( 'Cần lưu ý' ) . $p( 'Nội dung cần nhấn mạnh.' ) . '</div><!-- /wp:group -->' ),
		'nut-keu-goi' => array( 'Nút kêu gọi hành động', 'Một nút dẫn tới form đăng ký, bài liên quan hoặc tài liệu.',
			$p( 'Một câu dẫn ngắn trước nút.' ) . '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Đăng ký ngay</a></div><!-- /wp:button --></div><!-- /wp:buttons -->' ),
	);
	foreach ( $list as $slug => $d ) {
		register_block_pattern( 'agris-move/' . $slug, array(
			'title' => $d[0], 'description' => $d[1], 'categories' => array( 'agris' ),
			'postTypes' => array( 'post' ), 'content' => $d[2],
		) );
	}
} );
