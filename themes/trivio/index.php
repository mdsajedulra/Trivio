<?php
/**
 * Fallback listing (blog, archives, generic search).
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap page page--text">
	<h1 class="page__title">
		<?php
		if ( is_search() ) {
			echo esc_html( 'Results for "' . get_search_query() . '"' );
		} elseif ( is_archive() ) {
			the_archive_title();
		} elseif ( is_singular() ) {
			single_post_title();
		} else {
			echo esc_html( get_bloginfo( 'name' ) );
		}
		?>
	</h1>
	<?php if ( have_posts() ) : ?>
		<?php if ( is_singular() ) : ?>
			<?php
			while ( have_posts() ) {
				the_post();
				echo '<div class="prose">';
				the_content();
				echo '</div>';
			}
			?>
		<?php else : ?>
			<ul class="postlist">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<li><a href="<?php the_permalink(); ?>"><h2><?php the_title(); ?></h2></a><p><?php echo esc_html( get_the_excerpt() ); ?></p></li>
				<?php endwhile; ?>
			</ul>
			<?php the_posts_pagination(); ?>
		<?php endif; ?>
	<?php else : ?>
		<p>Nothing found.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
