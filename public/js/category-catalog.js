/*
 * Danh mục BTP / TP (10/12/2026): đẩy nội dung xuống dưới topNAV (fixed-top) và cho tiêu đề bảng dính ngay
 * dưới topNAV. Chiều cao topNAV đổi theo cỡ chữ / thu phóng trình duyệt nên đo bằng JS, không đặt cứng.
 * CSS mặc định ở public/css/category-catalog.css (.catalog-page padding-top 72px).
 */
$(function () {
    var page = $('.catalog-page');
    if (!page.length) return;

    function fitUnderTopNav() {
        var nav = $('nav.main-header.fixed-top');
        if (!nav.length) return;
        var h = Math.ceil(nav.outerHeight());
        page.css('padding-top', h + 12);
        page.find('table.catalog-table > thead').css('top', h);
    }

    fitUnderTopNav();
    $(window).on('resize', fitUnderTopNav);
});
