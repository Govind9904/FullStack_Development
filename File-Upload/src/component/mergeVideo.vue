<template>
  <div class="merge-container">
    <!-- Sidebar for Previous Merged Videos -->
    <div class="sidebar">
      <h3>📂 Previous Merged Videos</h3>
      <div class="merged-list">
        <div
          v-for="video in mergedVideos"
          :key="video.id"
          class="merged-item"
          @click="showPreview(video.file_path)"
        >
          <video :src="getVideoUrl(video.file_path)" muted></video>
          <p>{{ video.file_name }}</p>
        </div>
      </div>
    </div>

    <!-- Main Section -->
    <div class="main-content">
      <h2>🎞 Merge Two Videos</h2>

      <!-- Select Buttons -->
      <div class="upload-section">
        <label class="upload-btn">
          <input type="file" accept="video/*" hidden @change="handleVideoSelect($event, 1)" />
          🎬 Select Video 1
        </label>

        <label class="upload-btn">
          <input type="file" accept="video/*" hidden @change="handleVideoSelect($event, 2)" />
          🎥 Select Video 2
        </label>
      </div>

      <!-- Selected Videos Preview -->
      <div v-if="video1Url || video2Url" class="preview-section">
        <h3>Selected Videos:</h3>
        <div class="preview-list">
          <video v-if="video1Url" :src="video1Url" width="300"></video>
          <video v-if="video2Url" :src="video2Url" width="300"></video>
        </div>

        <button @click="mergeVideos" class="merge-btn">🚀 Merge Videos</button>
      </div>

      <!-- Merged Video Preview with Custom Controls -->
      <div v-if="mergedVideoUrl" class="merged-preview">
        <h3>✅ Merged Video Preview</h3>

        <div class="custom-player">
          <video
            ref="mergedVideo"
            :src="mergedVideoUrl"
            width="600"
            controls
            @timeupdate="updateProgress"
            @loadedmetadata="initTimeline"
          ></video>

          <div class="controls">
            <button @click="togglePlay">{{ isPlaying ? "⏸ Pause" : "▶ Play" }}</button>
            <button @click="toggleMute">{{ isMuted ? "🔇 Unmute" : "🔊 Mute" }}</button>
          </div>

          <!-- Timeline -->
          <div class="timeline" @click="seekVideo($event)">
            <div
              v-for="tick in timelineTicks"
              :key="tick"
              class="tick"
              :class="{ major: tick % 10 === 0 }"
              :style="{ left: tick * tickSpacing + 'px' }"
            >
              <span v-if="tick % 10 === 0">{{ tick }}</span>
            </div>

            <div class="progress-bar" :style="{ width: progress + '%' }"></div>
          </div>
        </div>
      </div>

      <button class="back-btn" @click="$router.push('/')">⬅ Back</button>
    </div>
  </div>
</template>

<script>
import axios from "axios";

export default {
  name: "MergeVideo",
  data() {
    return {
      video1: null,
      video2: null,
      video1Url: null,
      video2Url: null,
      mergedVideoUrl: null,
      mergedVideos: [],
      isPlaying: false,
      isMuted: false,
      progress: 0,
      duration: 0,
      timelineTicks: [],
      tickSpacing: 10, // pixels per second
    };
  },
  methods: {
    handleVideoSelect(e, num) {
      const file = e.target.files[0];
      if (!file) return;
      if (num === 1) {
        this.video1 = file;
        this.video1Url = URL.createObjectURL(file);
      } else {
        this.video2 = file;
        this.video2Url = URL.createObjectURL(file);
      }
    },

    async mergeVideos() {
      if (!this.video1 || !this.video2) {
        alert("Please select both videos to merge!");
        return;
      }

      const formData = new FormData();
      formData.append("video1", this.video1);
      formData.append("video2", this.video2);

      try {
        const res = await axios.post("http://127.0.0.1:8000/api/merge-videos", formData, {
          headers: { "Content-Type": "multipart/form-data" },
        });

        this.mergedVideoUrl = res.data.merged_video_url;
        alert("✅ Videos merged successfully!");
        this.fetchMergedVideos();
      } catch (error) {
        console.error("Merge error:", error);
        alert("❌ Failed to merge videos!");
      }
    },

    async fetchMergedVideos() {
      try {
        const res = await axios.get("http://127.0.0.1:8000/api/merged");
        this.mergedVideos = res.data.data || res.data;
      } catch (error) {
        console.error("Error fetching merged videos:", error);
      }
    },

    getVideoUrl(path) {
      return `http://127.0.0.1:8000/storage/${path}`;
    },

    showPreview(path) {
      this.mergedVideoUrl = this.getVideoUrl(path);
      this.isPlaying = false;
      this.progress = 0;
    },

    togglePlay() {
      const video = this.$refs.mergedVideo;
      if (video.paused) {
        video.play();
        this.isPlaying = true;
      } else {
        video.pause();
        this.isPlaying = false;
      }
    },

    toggleMute() {
      const video = this.$refs.mergedVideo;
      video.muted = !video.muted;
      this.isMuted = video.muted;
    },

    updateProgress() {
      const video = this.$refs.mergedVideo;
      this.progress = (video.currentTime / video.duration) * 100;
    },

    seekVideo(event) {
      const rect = event.currentTarget.getBoundingClientRect();
      const clickX = event.clientX - rect.left;
      const width = rect.width;
      const video = this.$refs.mergedVideo;
      const newTime = (clickX / width) * video.duration;
      video.currentTime = newTime;
    },

    initTimeline() {
      const video = this.$refs.mergedVideo;
      this.duration = Math.floor(video.duration);
      this.timelineTicks = Array.from({ length: this.duration + 1 }, (_, i) => i);
    },
  },

  mounted() {
    this.fetchMergedVideos();
  },
};
</script>

<style scoped>
.merge-container {
  display: grid;
  grid-template-columns: 2fr 60%;
  gap: 20px;
  padding: 30px;
  font-family: "Poppins", sans-serif;
}

/* Sidebar */
.sidebar {
  background: #f4f4f4;
  border-left: 2px solid #ddd;
  padding: 15px;
  overflow-y: auto;
  border-radius: 8px;
}

.sidebar h3 {
  text-align: center;
  margin-bottom: 15px;
}

.merged-list {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 10px;
}

.merged-item {
  background: white;
  border-radius: 8px;
  padding: 10px;
  box-shadow: 0 0 5px rgba(0, 0, 0, 0.1);
  text-align: center;
  cursor: pointer;
}

.merged-item video {
  width: 100%;
  border-radius: 6px;
}

.main-content {
  text-align: center;
}

.upload-section {
  display: flex;
  justify-content: center;
  gap: 20px;
  margin: 20px 0;
}

.upload-btn {
  background: linear-gradient(45deg, #1e3c72, #2a5298);
  color: white;
  padding: 10px 25px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: 0.3s;
}
.upload-btn:hover {
  background: linear-gradient(45deg, #2a5298, #1e3c72);
}

.preview-list {
  display: flex;
  justify-content: center;
  gap: 20px;
  flex-wrap: wrap;
}

.merge-btn {
  background-color: #ffcc00;
  border: none;
  padding: 10px 25px;
  border-radius: 8px;
  font-weight: bold;
  cursor: pointer;
  margin-top: 20px;
  transition: 0.3s;
}
.merge-btn:hover {
  background-color: #ffd633;
}

/* Custom Player */
.custom-player {
  margin-top: 20px;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.controls {
  margin-top: 10px;
  display: flex;
  gap: 15px;
}

.controls button {
  background: #2a5298;
  color: white;
  border: none;
  padding: 8px 20px;
  border-radius: 8px;
  cursor: pointer;
}
.controls button:hover {
  background: #1e3c72;
}

.timeline {
  position: relative;
  width: 600px;
  height: 30px;
  background: #ddd;
  margin-top: 15px;
  border-radius: 6px;
  overflow: hidden;
  cursor: pointer;
}

.tick {
  position: absolute;
  width: 1px;
  background: #444;
  height: 10px;
  top: 10px;
}
.tick.major {
  height: 18px;
  background: #000;
}
.tick.major span {
  position: absolute;
  top: -18px;
  font-size: 10px;
  color: #333;
}

.progress-bar {
  position: absolute;
  top: 0;
  left: 0;
  height: 30px;
  background: #2a5298;
  transition: width 0.2s;
  opacity: 0.4;
}

.back-btn {
  background: #ccc;
  margin-top: 20px;
  border: none;
  padding: 8px 20px;
  border-radius: 6px;
  cursor: pointer;
}
</style>
