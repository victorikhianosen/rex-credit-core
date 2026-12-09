@if (config('services.appsflyer.app_id'))

<script>
  window.AppsFlyerSdkObject = "AF";

  window.AF = window.AF || function() {
    (window.AF.q = window.AF.q || []).push(
      [Date.now()].concat(Array.prototype.slice.call(arguments))
    );
  };

  window.AF.id = window.AF.id || {
    pba: {
      webAppId: "{{ config('services.appsflyer.app_id') }}"
    }
  };

  window.AF.plugins = {};

  window.AF_LOADER_CONFIG = {
    baseUrl: "https://websdk.appsflyersdk.com",
    plugins: ["pba"]
  };

  var loaderScript = document.createElement("script");
  loaderScript.src =
    "https://websdk.appsflyersdk.com/manifestLoader.v1.js";
  loaderScript.integrity =
    "sha384-Uncl2YwvjFpFz0PwEfl3bL/0JsOQcDFEpwXHzcN0MBavn9vvFEx5pZxADTq8h+CV";
  loaderScript.crossOrigin = "anonymous";
  loaderScript.async = true;

  document.head.appendChild(loaderScript);
</script>
@endif
