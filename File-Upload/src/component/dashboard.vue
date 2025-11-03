<template>
  <div class="video-editor-home">
    <h1>🎬 Video Editor</h1>
    <p>Welcome to your simple video editing tool. Choose an option below:</p>

    <div class="options">
      <button @click="goToCrop">✂️ Crop Video</button>
      <button @click="goToMerge">🎞 Merge Videos</button>
    </div>
  </div>
</template>

<script>
export default {
  name: "VideoEditorHome",
  methods: {
    goToCrop() {
      this.$router.push("/crop-video");
    },
    goToMerge() {
      this.$router.push("/merge-video");
    },
  },
};
</script>

<style scoped>
.video-editor-home {
  text-align: center;
  padding: 60px;
  font-family: "Poppins", sans-serif;
  background: linear-gradient(135deg, #1e3c72, #2a5298);
  color: white;
  min-height: 100vh;
}

h1 {
  font-size: 2.5rem;
  margin-bottom: 15px;
}

p {
  font-size: 1.1rem;
  margin-bottom: 30px;
}

.options {
  display: flex;
  justify-content: center;
  gap: 25px;
}

button {
  background-color: #ffffff;
  color: #1e3c72;
  border: none;
  padding: 15px 35px;
  border-radius: 10px;
  font-size: 1.1rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

button:hover {
  background-color: #ffcc00;
  color: #000;
  transform: scale(1.05);
}
</style>
