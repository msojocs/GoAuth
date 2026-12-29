const apiBase = 'https://api.goauth.jysafe.cn';

function goauthRequest(path, data, onSuccess, onFailure) {
  wx.request({
    url: apiBase + '/v2/' + path,
    method: 'POST',
    header: { 'content-type': 'application/x-www-form-urlencoded' },
    data: data,
    success: result => {
      if (result.statusCode === 200 && result.data && result.data.code === 200) {
        onSuccess(result.data);
      } else {
        onFailure();
      }
    },
    fail: onFailure
  });
}

Page({
  data: {
    action: 'index',
    attention: '',
    authorizeContent: '',
    busy: false
  },

  bindViewTap: function () {
    wx.navigateTo({ url: '../logs/logs' });
  },

  onLoad: function (query) {
    if (!query.scene) {
      return;
    }
    if (!/^[0-9a-f]{32}$/.test(query.scene)) {
      this.showError();
      return;
    }
    this.scene = query.scene;
    goauthRequest('site', { scene: this.scene }, result => {
      this.setData({ action: 'authorize', authorizeContent: '站点：' + result.site });
    }, () => this.showError());
  },

  buInfo: function () {
    this.setData({ action: 'appInfo' });
  },

  readOver: function () {
    this.setData({ action: 'index' });
  },

  authorizeCancel: function () {
    this.setData({ action: 'index' });
  },

  authorizeOK: function () {
    if (this.data.busy || this.data.action !== 'authorize') {
      return;
    }
    this.setData({ busy: true });
    wx.login({
      success: result => {
        if (!result.code) {
          this.showError();
          return;
        }
        goauthRequest('authorize', { scene: this.scene, code: result.code }, () => {
          this.setData({ action: 'index', busy: false });
          wx.showToast({ title: '授权成功', icon: 'success' });
        }, () => this.showError());
      },
      fail: () => this.showError()
    });
  },

  showError: function () {
    this.setData({ busy: false });
    wx.showToast({ title: '授权失败，请重新扫码', icon: 'none' });
  }
});
