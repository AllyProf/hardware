<style>
  .role-form-page .role-preset-bar .role-preset-btn,
  .role-form-page .role-preset-bar #clearAllPermissionsBtn {
    flex-shrink: 0;
  }
  .role-form-page .animated-checkbox .label-text {
    line-height: 1.4;
    word-break: break-word;
  }

  @media (max-width: 991.98px) {
    .role-form-page { overflow-x: hidden; max-width: 100%; padding-bottom: 24px; }
    .role-form-page .app-title { display: none !important; }
    .role-form-page .alert-light { display: none; }
    .role-form-page .tile { border-radius: 12px; }
    .role-form-page .tile-footer {
      position: sticky;
      bottom: calc(64px + env(safe-area-inset-bottom, 0px));
      z-index: 30;
      background: #fff;
      display: flex;
      gap: 8px;
      padding-top: 8px;
    }
    .role-form-page .tile-footer .btn {
      flex: 1;
      min-height: 46px;
      border-radius: 12px;
      font-weight: 700;
      margin: 0 !important;
    }
  }

  @media (max-width: 767.98px) {
    .role-form-page .app-title { flex-direction: column; align-items: flex-start !important; }
    .role-form-page .app-title h1 { font-size: 1.15rem; }
    .role-form-page .tile-body,
    .role-form-page .tile-footer { padding-left: 16px; padding-right: 16px; }
    .role-form-page .tile-footer { display: flex; flex-direction: column; gap: 8px; }
    .role-form-page .tile-footer .btn { width: 100%; margin: 0 !important; }
    .role-form-page .permission-group-header {
      flex-direction: column;
      align-items: flex-start !important;
      gap: 8px;
    }
    .role-form-page .permission-group-actions {
      width: 100%;
      display: flex;
    }
    .role-form-page .permission-group-actions .btn {
      flex: 1 1 50%;
    }
    .role-form-page .role-preset-bar {
      flex-direction: column;
      align-items: stretch !important;
    }
    .role-form-page .role-preset-bar > span {
      margin-right: 0 !important;
    }
    .role-form-page .role-preset-bar .role-preset-btn,
    .role-form-page .role-preset-bar #clearAllPermissionsBtn {
      width: 100%;
      margin-right: 0 !important;
    }
  }
</style>
