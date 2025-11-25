<?php
/**
 * Article Generator Admin Page
 *
 * @package AI_Writer_Drafts
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once plugin_dir_path( dirname( __FILE__ ) ) . 'class-article-generator.php';

class AIWD_Generator_Page {
    
    /**
     * Render generator page
     */
    public static function render() {
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'ai-writer-drafts' ) );
        }
        
        // Get active provider for display
        $active_provider = get_option( 'aiwd_active_provider', 'openai' );
        $provider_names  = array(
            'openai'            => 'OpenAI',
            'claude'            => 'Claude',
            'openai_compatible' => 'Tương Thích OpenAI',
            'gemini'            => 'Google Gemini',
        );
        $provider_display = isset( $provider_names[ $active_provider ] ) ? $provider_names[ $active_provider ] : $active_provider;
        
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'AI Writer - Tạo Bài Viết', 'ai-writer-drafts' ); ?></h1>
            
            <div class="notice notice-info">
                <p>
                    <strong><?php esc_html_e( 'Nhà cung cấp AI đang dùng:', 'ai-writer-drafts' ); ?></strong> 
                    <?php echo esc_html( $provider_display ); ?>
                    &nbsp;|&nbsp;
                    <a href="<?php echo esc_url( admin_url( 'options-general.php?page=ai-writer-settings' ) ); ?>">
                        <?php esc_html_e( 'Thay đổi cài đặt', 'ai-writer-drafts' ); ?>
                    </a>
                </p>
            </div>
            
            <div id="aiwd-message-container"></div>
            
            <div class="aiwd-layout-container" style="display: flex; flex-wrap: wrap; gap: 20px; margin-top: 20px;">
                <!-- Left Column: Input Form -->
                <div class="aiwd-left-column" style="flex: 1; min-width: 300px; max-width: 100%;">
                    <div class="postbox" style="padding: 20px;">
                        <h2 class="hndle" style="margin-top: 0;"><?php esc_html_e( 'Thông tin bài viết', 'ai-writer-drafts' ); ?></h2>
                        <form id="aiwd-form" method="post" action="">
                            <?php wp_nonce_field( 'aiwd_generate_article', 'aiwd_nonce' ); ?>
                            <input type="hidden" name="action" value="aiwd_generate_article" />
                            
                            <table class="form-table" role="presentation" style="margin-top: 0;">
                                <tbody>
                                    <!-- Lĩnh vực -->
                                    <tr>
                                        <th scope="row">
                                            <label for="domain"><?php esc_html_e( 'Lĩnh vực', 'ai-writer-drafts' ); ?></label>
                                        </th>
                                        <td>
                                            <input name="domain" id="domain" type="text" class="regular-text" 
                                                   placeholder="VD: Marketing, Sức khỏe, Công nghệ" />
                                            <p class="description"><?php esc_html_e( 'Lĩnh vực chuyên môn của bài viết', 'ai-writer-drafts' ); ?></p>
                                        </td>
                                    </tr>
                                    
                                    <!-- Đối tượng mục tiêu -->
                                    <tr>
                                        <th scope="row">
                                            <label for="audience"><?php esc_html_e( 'Đối tượng mục tiêu', 'ai-writer-drafts' ); ?></label>
                                        </th>
                                        <td>
                                            <input name="audience" id="audience" type="text" class="regular-text" 
                                                   placeholder="VD: Chủ doanh nghiệp nhỏ, Người mới bắt đầu" />
                                            <p class="description"><?php esc_html_e( 'Ai sẽ đọc bài viết này?', 'ai-writer-drafts' ); ?></p>
                                        </td>
                                    </tr>
                                    
                                    <!-- Số từ -->
                                    <tr>
                                        <th scope="row">
                                            <label for="wordCount"><?php esc_html_e( 'Số từ', 'ai-writer-drafts' ); ?></label>
                                        </th>
                                        <td>
                                            <select name="wordCount" id="wordCount">
                                                <option value="1000">1000 từ</option>
                                                <option value="1500">1500 từ</option>
                                                <option value="2000" selected>2000 từ</option>
                                                <option value="2500">2500 từ</option>
                                                <option value="3000">3000 từ</option>
                                            </select>
                                        </td>
                                    </tr>
                                    
                                    <!-- Chủ đề -->
                                    <tr>
                                        <th scope="row">
                                            <label for="topic"><?php esc_html_e( 'Chủ đề bài viết', 'ai-writer-drafts' ); ?> <span style="color:#d63638">*</span></label>
                                        </th>
                                        <td>
                                            <input name="topic" id="topic" type="text" class="large-text" required
                                                   placeholder="VD: 10 cách tối ưu SEO cho website WordPress" />
                                        </td>
                                    </tr>
                                    
                                    <!-- Từ khóa chính -->
                                    <tr>
                                        <th scope="row">
                                            <label for="mainKeyword"><?php esc_html_e( 'Từ khóa chính', 'ai-writer-drafts' ); ?> <span style="color:#d63638">*</span></label>
                                        </th>
                                        <td>
                                            <input name="mainKeyword" id="mainKeyword" type="text" class="regular-text" required
                                                   placeholder="VD: tối ưu SEO" />
                                        </td>
                                    </tr>
                                    
                                    <!-- Từ khóa phụ -->
                                    <tr>
                                        <th scope="row">
                                            <label for="secondaryKeywords"><?php esc_html_e( 'Từ khóa phụ', 'ai-writer-drafts' ); ?></label>
                                        </th>
                                        <td>
                                            <input name="secondaryKeywords" id="secondaryKeywords" type="text" class="large-text" 
                                                   placeholder="Các từ khóa liên quan, cách nhau bởi dấu phẩy" />
                                        </td>
                                    </tr>
                                    
                                    <!-- Content Gap -->
                                    <tr>
                                        <th scope="row">
                                            <label for="contentGap"><?php esc_html_e( 'Hướng dẫn nội dung (Tham khảo nội dung)', 'ai-writer-drafts' ); ?></label>
                                        </th>
                                        <td>
                                            <textarea name="contentGap" id="contentGap" rows="5" class="large-text" 
                                                      placeholder="Nhập các hướng dẫn cụ thể về nội dung cần viết, ví dụ: Tập trung vào on-page SEO, đề cập đến meta tags, sitemap..."></textarea>
                                            <p class="description"><?php esc_html_e( 'Các hướng dẫn chi tiết về nội dung bạn muốn AI viết', 'ai-writer-drafts' ); ?></p>
                                        </td>
                                    </tr>
                                    
                                    <!-- Cấu trúc bài viết -->
                                    <tr>
                                        <th scope="row">
                                            <label for="structure"><?php esc_html_e( 'Cấu trúc bài viết', 'ai-writer-drafts' ); ?></label>
                                        </th>
                                        <td>
                                            <select name="structure" id="structure" class="regular-text">
                                                <option value="Bài viết chuẩn SEO">Bài viết chuẩn SEO</option>
                                                <option value="Bài viết dạng danh sách (Listicle)">Bài viết dạng danh sách (Listicle)</option>
                                                <option value="Bài viết hướng dẫn (How-to Guide)">Bài viết hướng dẫn (How-to Guide)</option>
                                                <option value="Bài viết đánh giá (Review Article)">Bài viết đánh giá (Review)</option>
                                                <option value="Bài viết so sánh (Comparison Article)">Bài viết so sánh (Comparison)</option>
                                            </select>
                                        </td>
                                    </tr>
                                    
                                    <!-- Phong cách viết -->
                                    <tr>
                                        <th scope="row">
                                            <label for="style"><?php esc_html_e( 'Phong cách viết', 'ai-writer-drafts' ); ?></label>
                                        </th>
                                        <td>
                                            <select name="style" id="style" class="regular-text">
                                                <option value="Chuyên nghiệp">Chuyên nghiệp</option>
                                                <option value="Thân thiện">Thân thiện</option>
                                                <option value="Hài hước">Hài hước</option>
                                                <option value="Học thuật">Học thuật</option>
                                                <option value="Thuyết phục">Thuyết phục</option>
                                            </select>
                                        </td>
                                    </tr>
                                    
                                    <!-- Search Intent -->
                                    <tr>
                                        <th scope="row">
                                            <label for="intent"><?php esc_html_e( 'Search Intent', 'ai-writer-drafts' ); ?></label>
                                        </th>
                                        <td>
                                            <select name="intent" id="intent" class="regular-text">
                                                <option value="Thông tin (Informational)">Thông tin (Informational)</option>
                                                <option value="Điều tra thương mại (Commercial Investigation)">Điều tra thương mại (Commercial Investigation)</option>
                                                <option value="Giao dịch (Transactional)">Giao dịch (Transactional)</option>
                                                <option value="Điều hướng (Navigational)">Điều hướng (Navigational)</option>
                                            </select>
                                            <p class="description"><?php esc_html_e( 'Ý định tìm kiếm của người dùng', 'ai-writer-drafts' ); ?></p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            
                            <p class="submit" style="padding-bottom: 0; margin-bottom: 0;">
                                <button type="submit" id="aiwd-submit-btn" class="button button-primary button-hero" style="display: inline-flex; align-items: center; width: 100%; justify-content: center;">
                                    <span class="dashicons dashicons-edit" style="margin-right: 5px;"></span>
                                    <?php esc_html_e( 'Viết Bài Ngay', 'ai-writer-drafts' ); ?>
                                </button>
                                <span id="aiwd-loading" style="display:none; margin-top: 10px; text-align: center; color:#666;">
                                    <span class="spinner is-active" style="float:none;margin:0 5px 0 0"></span>
                                    <?php esc_html_e( 'AI đang viết bài, vui lòng đợi (có thể mất 30-60 giây)...', 'ai-writer-drafts' ); ?>
                                </span>
                            </p>
                        </form>
                    </div>
                </div>

                <!-- Right Column: Result -->
                <div class="aiwd-right-column" style="flex: 1; min-width: 300px;">
                    <div id="aiwd-result-placeholder" style="background: #fff; border: 1px dashed #ccc; padding: 40px; text-align: center; color: #777; border-radius: 4px;">
                        <span class="dashicons dashicons-format-aside" style="font-size: 48px; width: 48px; height: 48px; color: #ccc;"></span>
                        <p><?php esc_html_e( 'Kết quả bài viết sẽ hiển thị ở đây sau khi AI viết xong.', 'ai-writer-drafts' ); ?></p>
                    </div>

                    <div id="aiwd-result-container" style="display:none;">
                        <div class="postbox" style="padding: 20px;">
                            <h2 class="hndle" style="margin-top: 0; display: flex; justify-content: space-between; align-items: center;">
                                <span><?php esc_html_e( 'Kết quả bài viết', 'ai-writer-drafts' ); ?></span>
                                <span id="aiwd-word-count" style="color:#666;font-size:14px;font-weight:normal;"></span>
                            </h2>
                            
                            <div id="aiwd-content" style="background:#f9f9f9; border:1px solid #ddd; padding:20px; border-radius:4px; margin-bottom: 15px; max-height: 600px; overflow-y: auto;"></div>
                            
                            <p style="margin-bottom: 0; text-align: right;">
                                <button id="aiwd-copy" class="button button-large">
                                    <span class="dashicons dashicons-clipboard" style="margin-top:3px"></span>
                                    <?php esc_html_e( 'Sao chép nội dung', 'ai-writer-drafts' ); ?>
                                </button>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="aiwd-footer" style="margin-top: 40px; border-top: 1px solid #ddd; padding-top: 20px; color: #666;">
                <h3><?php esc_html_e( 'Về công cụ AI Writer', 'ai-writer-drafts' ); ?></h3>
                <p><?php esc_html_e( 'AI Writer là công cụ hỗ trợ viết bài tự động sử dụng các mô hình ngôn ngữ tiên tiến nhất hiện nay như GPT-5.1, GPT-5, GPT-4.1, Claude 4.5. Plugin giúp bạn tạo ra nội dung chất lượng cao, chuẩn SEO chỉ trong vài giây.', 'ai-writer-drafts' ); ?></p>
                <p>
                    <strong><?php esc_html_e( 'Tác giả:', 'ai-writer-drafts' ); ?></strong> Phạm Ngọc Tú<br>
                    <strong><?php esc_html_e( 'Điện thoại:', 'ai-writer-drafts' ); ?></strong> 0896009111<br>
                    <strong><?php esc_html_e( 'Website:', 'ai-writer-drafts' ); ?></strong> <a href="https://congcuseoai.com" target="_blank" style="text-decoration: none; color: #2271b1;">congcuseoai.com</a><br>
                    <strong><?php esc_html_e( 'Donate Cafe:', 'ai-writer-drafts' ); ?></strong> <span style="color: #d63638; font-weight: bold;">688859999</span> - Ngân hàng VIB
                </p>
            </div>
        
        <script>
        var ajaxurl = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';
        (function($) {
            $(document).ready(function() {
                var $form = $('#aiwd-form');
                var $submitBtn = $('#aiwd-submit-btn');
                var $loading = $('#aiwd-loading');
                var $messageContainer = $('#aiwd-message-container');
                var $resultContainer = $('#aiwd-result-container');
                var $resultPlaceholder = $('#aiwd-result-placeholder');
                var $content = $('#aiwd-content');
                var $wordCount = $('#aiwd-word-count');
                var $copyBtn = $('#aiwd-copy');
                
                $form.on('submit', function(e) {
                    e.preventDefault();
                    
                    // Reset UI
                    $messageContainer.empty();
                    $resultContainer.hide();
                    $resultPlaceholder.show();
                    $submitBtn.prop('disabled', true);
                    $loading.show();
                    
                    var formData = $form.serialize();
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: formData,
                        timeout: 300000, // 5 phút
                        success: function(response) {
                            $loading.hide();
                            $submitBtn.prop('disabled', false);
                            
                            if (response.success) {
                                // Show success message
                                $messageContainer.html('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>');
                                
                                // Show content
                                $content.html(response.data.content);
                                $resultPlaceholder.hide();
                                $resultContainer.show();
                                
                                // Count words
                                var text = $content.text() || '';
                                var words = text.trim().split(/\s+/).filter(function(w) { return w.length > 0; });
                                $wordCount.html('📊 Số từ: <strong>' + words.length + '</strong>');
                                
                                // Scroll to result (optional in 2-column layout, but good for mobile)
                                if ($(window).width() < 782) {
                                    $('html, body').animate({
                                        scrollTop: $resultContainer.offset().top - 50
                                    }, 500);
                                }
                            } else {
                                // Show error
                                $messageContainer.html('<div class="notice notice-error is-dismissible"><p>' + (response.data || 'Đã có lỗi xảy ra') + '</p></div>');
                            }
                        },
                        error: function(xhr, status, error) {
                            $loading.hide();
                            $submitBtn.prop('disabled', false);
                            
                            var errorMsg = 'Lỗi kết nối: ' + error;
                            if (status === 'timeout') {
                                errorMsg = '⚠️ Quá thời gian chờ (Timeout). Bài viết quá dài hoặc server phản hồi chậm. Vui lòng kiểm tra mục <strong>Bài viết (Posts)</strong>, có thể bản nháp đã được lưu thành công.';
                            } else if (xhr.responseText) {
                                // Try to parse JSON error from server if available
                                try {
                                    var jsonResp = JSON.parse(xhr.responseText);
                                    if (jsonResp && jsonResp.data) {
                                        errorMsg = jsonResp.data;
                                    }
                                } catch(e) {}
                            }
                            
                            $messageContainer.html('<div class="notice notice-error is-dismissible"><p>' + errorMsg + '</p></div>');
                        }
                    });
                });
                
                // Copy to clipboard
                $copyBtn.on('click', function(e) {
                    e.preventDefault();
                    var $temp = $("<textarea>");
                    $("body").append($temp);
                    $temp.val($content.text()).select();
                    document.execCommand("copy");
                    $temp.remove();
                    
                    var originalText = $copyBtn.html();
                    $copyBtn.html('<span class="dashicons dashicons-yes" style="margin-top:3px"></span> Đã sao chép!').css('color', '#008000');
                    
                    setTimeout(function() {
                        $copyBtn.html(originalText).css('color', '');
                    }, 2000);
                });
            });
        })(jQuery);
        </script>
        <?php
    }
    /**
     * Handle AJAX request for article generation
     */
    public static function handle_ajax_request() {
        check_ajax_referer( 'aiwd_generate_article', 'aiwd_nonce' );
        
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( __( 'Bạn không có quyền thực hiện hành động này.', 'ai-writer-drafts' ) );
        }
        
        $topic = isset( $_POST['topic'] ) ? sanitize_text_field( wp_unslash( $_POST['topic'] ) ) : '';
        $main_keyword = isset( $_POST['mainKeyword'] ) ? sanitize_text_field( wp_unslash( $_POST['mainKeyword'] ) ) : '';
        
        if ( empty( $topic ) || empty( $main_keyword ) ) {
            wp_send_json_error( __( 'Vui lòng điền đầy đủ Chủ đề và Từ khóa chính.', 'ai-writer-drafts' ) );
        }
        
        $params = array(
            'domain'               => isset( $_POST['domain'] ) ? sanitize_text_field( wp_unslash( $_POST['domain'] ) ) : '',
            'audience'             => isset( $_POST['audience'] ) ? sanitize_text_field( wp_unslash( $_POST['audience'] ) ) : '',
            'word_count'           => isset( $_POST['wordCount'] ) ? intval( $_POST['wordCount'] ) : 2000,
            'topic'                => $topic,
            'main_keyword'         => $main_keyword,
            'secondary_keywords'   => isset( $_POST['secondaryKeywords'] ) ? sanitize_text_field( wp_unslash( $_POST['secondaryKeywords'] ) ) : '',
            'content_gap'          => isset( $_POST['contentGap'] ) ? sanitize_textarea_field( wp_unslash( $_POST['contentGap'] ) ) : '',
            'structure'            => isset( $_POST['structure'] ) ? sanitize_text_field( wp_unslash( $_POST['structure'] ) ) : 'Bài viết chuẩn SEO',
            'style'                => isset( $_POST['style'] ) ? sanitize_text_field( wp_unslash( $_POST['style'] ) ) : 'Chuyên nghiệp',
            'intent'               => isset( $_POST['intent'] ) ? sanitize_text_field( wp_unslash( $_POST['intent'] ) ) : 'Thông tin (Informational)',
        );
        
        // Increase time limit for AI generation
        if ( function_exists( 'set_time_limit' ) ) {
            set_time_limit( 300 ); // 5 minutes
        }
        
        try {
            $result = AIWD_Article_Generator::generate_article( $params );
            
            if ( $result['success'] ) {
                $edit_link = get_edit_post_link( $result['post_id'], '' );
                $success_message = sprintf(
                    /* translators: %1$s: opening anchor tag, %2$s: closing anchor tag */
                    __( 'Đã tạo bản nháp thành công! %1$sSửa bài ngay%2$s', 'ai-writer-drafts' ),
                    '<a href="' . esc_url( $edit_link ) . '" class="button button-primary" style="margin-left:10px" target="_blank">',
                    '</a>'
                );
                
                wp_send_json_success( array(
                    'content' => $result['content'],
                    'message' => $success_message,
                ) );
            } else {
                wp_send_json_error( $result['error'] );
            }
        } catch ( Exception $e ) {
            wp_send_json_error( 'Exception: ' . $e->getMessage() );
        } catch ( Error $e ) {
            wp_send_json_error( 'Fatal Error: ' . $e->getMessage() );
        }
    }
}
