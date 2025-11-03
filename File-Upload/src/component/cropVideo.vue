<template>
  <div class="main-container">
    <!-- Sidebar -->
    <aside class="sidebar">
      <h3>🎞 Cropped Videos</h3>

      <div v-if="croppedVideos.length === 0" class="empty">
        No cropped videos yet
      </div>

      <div v-else class="video-grid">
        <div
          v-for="(video, index) in croppedVideos"
          :key="index"
          class="video-item"
          :class="{ active: croppedVideoUrl === video.cropped_url }"
          @click="playCroppedVideo(video.cropped_url)"
        >
          <video :src="video.cropped_url" muted></video>
          <p>{{ video.original_filename }}</p>
        </div>
      </div>
    </aside>

    <!-- Main Crop Section -->
    <div class="crop-container">
      <h2>✂️ Crop Video</h2>

      <!-- Upload Section -->
      <div class="upload-section">
        <label class="file-btn">
          📁 Select Video
          <input type="file" accept="video/*" hidden @change="handleFileSelect" />
        </label>
      </div>

      <button class="back-btn" @click="$router.push('/')">⬅ Back</button>

      <!-- Video Preview -->
      <div v-if="videoUrl" class="video-preview">
        <video
          ref="videoRef"
          :src="videoUrl"
          @loadedmetadata="handleMetadataLoaded"
          @timeupdate="updateCurrentTime"
        ></video>

        <!-- Custom Controls -->
        <div class="controls">
          <button @click="togglePlay">{{ isPlaying ? '⏸ Pause' : '▶ Play' }}</button>

          <!-- Custom Volume -->
          🔊
          <input
            type="range"
            min="0"
            max="1"
            step="0.01"
            v-model="volume"
            @input="setVolume"
          />
        </div>

        <!-- Custom Timeline -->
        <div
          class="timeline"
          ref="timeline"
          @click="seekVideo"
          @dblclick="handleDoubleClick"
        >
          <!-- Tick Marks -->
          <div class="ticks">
            <div
              v-for="n in Math.ceil(duration)"
              :key="n"
              :class="['tick', n % 10 === 0 ? 'big' : 'small']"
              :style="{ left: (n / duration) * 100 + '%' }"
            ></div>
          </div>

          <!-- Start and End Markers -->
          <div
            class="start-marker"
            :style="{ left: (startTime / duration) * 100 + '%' }"
            @mousedown.prevent="startDragging('start')"
          ></div>

          <div
            class="end-marker"
            :style="{ left: (endTime / duration) * 100 + '%' }"
            @mousedown.prevent="startDragging('end')"
          ></div>

          <!-- Progress -->
          <div class="progress" :style="{ width: progressPercent + '%' }"></div>
        </div>

        <!-- Time Info -->
        <div class="time-info">
          <p>⏱ Duration: {{ duration.toFixed(2) }}s</p>
          <p>🎯 Current: {{ currentTime.toFixed(2) }}s</p>
        </div>
      </div>

      <!-- Crop Controls -->
      <div v-if="videoUrl" class="crop-controls">
        <button class="crop-btn" @click="handleCrop" :disabled="loading">
          {{ loading ? 'Cropping...' : '✂ Crop Video' }}
        </button>
      </div>

      <!-- Cropped Preview -->
      <div v-if="croppedVideoUrl" class="cropped-preview">
        <h3>🎬 Cropped Video Preview</h3>
        <video :src="croppedVideoUrl" controls></video>
      </div>
    </div>
  </div>
</template>

<script>
import axios from "axios";

export default {
  name: "CropVideo",
  data() {
    return {
      videoUrl: null,
      croppedVideoUrl: null,
      videoFile: null,
      startTime: 0,
      endTime: 0,
      duration: 0,
      currentTime: 0,
      loading: false,
      croppedVideos: [],
      isPlaying: false,
      dragging: null,
      volume: 1,
    };
  },
  mounted() {
    this.fetchAllCroppedVideos();
    window.addEventListener("mouseup", this.stopDragging);
    window.addEventListener("mousemove", this.dragMarker);
  },
  beforeUnmount() {
    window.removeEventListener("mouseup", this.stopDragging);
    window.removeEventListener("mousemove", this.dragMarker);
  },
  computed: {
    progressPercent() {
      return (this.currentTime / this.duration) * 100 || 0;
    },
  },
  methods: {
    async fetchAllCroppedVideos() {
      try {
        const res = await axios.get("http://localhost:8000/api/cropped-videos");
        console.log(res);
        this.croppedVideos = res.data;
      } catch (err) {
        console.error("Error fetching cropped videos:", err);
      }
    },

    handleFileSelect(e) {
      const file = e.target.files[0];
      if (file) {
        this.videoFile = file;
        this.videoUrl = URL.createObjectURL(file);
        this.croppedVideoUrl = null;
      }
    },

    handleMetadataLoaded() {
      this.duration = this.$refs.videoRef.duration;
      this.endTime = this.duration;
    },

    updateCurrentTime() {
      this.currentTime = this.$refs.videoRef.currentTime;
    },

    togglePlay() {
      const video = this.$refs.videoRef;
      if (this.isPlaying) {
        video.pause();
      } else {
        video.play();
      }
      this.isPlaying = !this.isPlaying;
    },

    setVolume() {
      this.$refs.videoRef.volume = this.volume;
    },

    seekVideo(e) {
      const rect = this.$refs.timeline.getBoundingClientRect();
      const clickX = e.clientX - rect.left;
      const newTime = (clickX / rect.width) * this.duration;
      this.$refs.videoRef.currentTime = newTime;
    },

    handleDoubleClick(e) {
      const rect = this.$refs.timeline.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const newTime = (x / rect.width) * this.duration;

      if (Math.abs(newTime - this.startTime) < Math.abs(newTime - this.endTime)) {
        this.startTime = newTime;
      } else {
        this.endTime = newTime;
      }
    },

    startDragging(type) {
      this.dragging = type;
    },

    dragMarker(e) {
      if (!this.dragging) return;
      const rect = this.$refs.timeline.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const time = Math.max(0, Math.min((x / rect.width) * this.duration, this.duration));

      if (this.dragging === "start") {
        this.startTime = Math.min(time, this.endTime - 0.1);
      } else {
        this.endTime = Math.max(time, this.startTime + 0.1);
      }
    },

    stopDragging() {
      this.dragging = null;
    },

    async handleCrop() {
      if (!this.videoFile) {
        alert("Please select a video first!");
        return;
      }

      if (this.startTime >= this.endTime) {
        alert("End time must be greater than start time!");
        return;
      }

      this.loading = true;

      try {
        const formData = new FormData();
        formData.append("video_url", this.videoFile);
        formData.append("start", this.startTime);
        formData.append("end", this.endTime);

        const res = await axios.post("http://localhost:8000/api/crop-video", formData, {
          headers: { "Content-Type": "multipart/form-data" },
        });
        console.log(res)

        this.croppedVideoUrl = res.data.cropped_video;
        await this.fetchAllCroppedVideos();
      } catch (err) {
        console.error("Error cropping video:", err);
        alert("Crop failed — check backend logs!");
      } finally {
        this.loading = false;
      }
    },

    playCroppedVideo(url) {
      this.croppedVideoUrl = url;
    },
  },
};
</script>

<style scoped>
.main-container {
  display: flex;
  background: #181818;
  color: #fff;
  min-height: 100vh;
}

/* Sidebar */
.sidebar {
  width: 320px;
  background: #222;
  padding: 20px;
  border-right: 2px solid #333;
  overflow-y: auto;
}

.sidebar h3 {
  color: #00bcd4;
  margin-bottom: 15px;
  text-align: center;
}

.video-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}

.video-item {
  background: #2e2e2e;
  padding: 10px;
  border-radius: 10px;
  text-align: center;
  cursor: pointer;
  transition: 0.3s;
}

.video-item video {
  width: 100%;
  border-radius: 6px;
}

.video-item.active {
  background: #28a745;
}

.video-item:hover {
  background: #00bcd4;
}

.empty {
  color: #aaa;
  text-align: center;
  font-size: 0.9rem;
  margin-top: 20px;
}

/* Crop Section */
.crop-container {
  flex: 1;
  padding: 30px;
  text-align: center;
}

.file-btn {
  background: #007bff;
  color: #fff;
  padding: 12px 20px;
  border-radius: 8px;
  cursor: pointer;
  transition: 0.3s;
}

.file-btn:hover {
  background: #0056b3;
}

/* Custom Controls */
.controls {
  margin-top: 10px;
  display: flex;
  justify-content: center;
  gap: 15px;
  align-items: center;
}

/* Timeline */
.timeline {
  position: relative;
  height: 10px;
  background: #333;
  border: 2px solid #00bcd4;
  border-radius: 10px;
  margin: 20px auto;
  width: 90%;
  cursor: pointer;
}

.ticks .tick {
  position: absolute;
  width: 1px;
  background: #666;
  bottom: 0;
}

.tick.small {
  height: 6px;
}

.tick.big {
  height: 10px;
  background: #fff;
}

.progress {
  position: absolute;
  height: 100%;
  background: #28a745;
  top: 0;
  left: 0;
  border-radius: 10px;
}

.start-marker,
.end-marker {
  position: absolute;
  width: 10px;
  height: 20px;
  top: -6px;
  cursor: ew-resize;
  border-radius: 4px;
}

.start-marker {
  background: #ff5722;
}

.end-marker {
  background: #2196f3;
}

.cropped-preview video {
  max-width: 100%;
  border-radius: 10px;
  margin-top: 10px;
}
</style>
