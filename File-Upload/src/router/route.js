import { createRouter, createWebHistory } from "vue-router";
import Dashboard from "@/component/dashboard.vue";
import mergeVideo from "@/component/mergeVideo.vue";
import cropVideo from "@/component/cropVideo.vue";

const routes = [
  {
    path: "/",
    component: Dashboard,
  },
  {
    path:'/merge-video',
    component:  mergeVideo,
  },
    {
    path:'/crop-video',
    component:  cropVideo,
  },
  {
    path: "/:pathMatch(.*)*", 
    redirect: "/",
  },
];

const router = createRouter({
  history: createWebHistory(), 
  routes,
});

export default router;
