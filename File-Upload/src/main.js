import { createApp } from "vue";
import App from "./App.vue";
import router from "./router/route.js";

// Import Bootstrap CSS
import "bootstrap/dist/css/bootstrap.min.css";

// Optional: Import Bootstrap JS if using components like modals, dropdowns
import "bootstrap/dist/js/bootstrap.bundle.min.js";

createApp(App).use(router).mount("#app");
