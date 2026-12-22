<style>
    /* Nhãn mốc thời gian dùng chung Lịch Sử Sản Xuất + Lịch Sử HC-BT (cùng màu / biểu tượng với trang Xác Nhận Hoàn Thành), chỉ hiển thị */
    .col-time {
        min-width: 330px;
    }

    .tf {
        display: flex;
        align-items: stretch;
        border: 1px solid #dee2e6;
        border-left: 4px solid var(--tf-color);
        border-radius: 4px;
        background: #fff;
        overflow: hidden;
    }

    .tf+.tf {
        margin-top: 5px;
    }

    .tf-label {
        flex: 0 0 140px;
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 0 8px;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.2;
        color: var(--tf-color);
        background: var(--tf-bg);
        white-space: nowrap;
        cursor: help;
    }

    .tf-label i {
        width: 16px;
        text-align: center;
    }

    .tf-value {
        flex: 1 1 auto;
        padding: 3px 8px;
        font-size: 17px;
        white-space: nowrap;
    }

    .tf-value.empty {
        color: #adb5bd;
        font-style: italic;
        font-size: 14px;
        align-self: center;
    }

    .tf-receive {
        --tf-color: #0062cc;
        --tf-bg: #e7f1ff;
    }

    .tf-yield {
        --tf-color: #1e7e34;
        --tf-bg: #e6f4ea;
    }

    .tf-end {
        --tf-color: #c94f0a;
        --tf-bg: #fdefe3;
    }

    .tf-clean {
        --tf-color: #117a8b;
        --tf-bg: #e3f4f7;
    }

    .tf-release {
        --tf-color: #5a32a3;
        --tf-bg: #efe9f9;
    }

    /* Ô không có mốc (vd. lịch BT không vệ sinh sau) */
    .tf-none {
        color: #adb5bd;
        font-style: italic;
        font-size: 14px;
    }
</style>
