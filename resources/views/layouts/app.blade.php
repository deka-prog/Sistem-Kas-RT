<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · Kas RT</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#212529;background:#f4f6f9;font-synthesis:none}
        *{box-sizing:border-box}body{margin:0}a{color:inherit;text-decoration:none}[hidden]{display:none!important}
        .shell{min-height:100vh;display:grid;grid-template-columns:245px 1fr}.sidebar{background:#343a40;color:#c2c7d0;padding:16px 10px;display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto}
        .brand{font-size:20px;font-weight:800;letter-spacing:-.4px;padding:4px 12px 30px}.brand span{color:#6ea8fe}
        .nav-label{font-size:12px;color:#c2c7d0;padding:0 12px;margin:14px 0 6px}
        .nav-link{padding:9px 12px;border-radius:5px;color:#c2c7d0;font-size:14px;margin:2px 0;display:block}.nav-link:hover,.nav-link.active{background:#007bff;color:white}.nav-link:focus-visible,.button:focus-visible{outline:2px solid #9ec5fe;outline-offset:2px}.nav-link{transition:background .15s ease}
        .nav-group{margin:4px 0}.nav-group summary{list-style:none;cursor:pointer;padding:11px 12px;border-radius:9px;background:#ffffff12;color:#eff8f5;font-size:14px;display:flex;justify-content:space-between;align-items:center}.nav-group summary::-webkit-details-marker{display:none}.nav-group summary::after{content:"⌄";color:#aac9c2;font-size:16px}.nav-group[open] summary::after{content:"⌃"}.nav-submenu{padding:4px 0 2px 10px}.nav-submenu .nav-link{font-size:13px;padding:9px 12px;color:#c5d9d4}.nav-submenu .nav-link.active{background:#1976e8;color:white}
        .user-avatar{width:37px;height:37px;flex:none;border-radius:50%;object-fit:cover;background:#d9ebe7;color:#164b4b;display:grid;place-items:center;font-size:15px;font-weight:800}.user-avatar-placeholder{display:grid;place-items:center}
        main{min-width:0;padding:0 clamp(18px,3vw,40px) 50px}.app-topbar{min-height:66px;display:flex;justify-content:flex-end;align-items:center;border-bottom:1px solid #e3eae7;margin:0 calc(clamp(18px,3vw,40px) * -1) 28px;padding:0 clamp(18px,3vw,40px);background:#fff}
        .account-menu{position:relative}.account-menu-trigger{list-style:none;cursor:pointer;display:flex;align-items:center;gap:8px;color:#313d39;font-size:14px;font-weight:600}.account-menu-trigger::-webkit-details-marker{display:none}.account-menu-trigger::after{content:"";width:0;height:0;border-left:4px solid transparent;border-right:4px solid transparent;border-top:5px solid #59645f}.account-menu-trigger .user-avatar{width:38px;height:38px}.account-menu-popover{position:absolute;z-index:20;right:0;top:calc(100% + 10px);width:205px;padding:6px;border:1px solid #e2e8e5;border-radius:12px;background:#fff;box-shadow:0 12px 30px #102e1d20}.account-menu-item{width:100%;min-height:39px;display:flex;align-items:center;gap:10px;padding:8px 10px;border:0;border-radius:7px;background:transparent;color:#4e5b55;font:inherit;font-size:13px;text-align:left;cursor:pointer}.account-menu-item:hover{background:#f1f5f3;color:#173b36}.account-menu-item svg{width:16px;height:16px;flex:none;color:#73817a}.account-menu-divider{height:1px;margin:5px 2px;background:#e9eeeb}.account-menu-popover form{margin:0}.account-menu-trigger:focus-visible,.account-menu-item:focus-visible{outline:2px solid #91c9b9;outline-offset:2px}
        .topline{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;margin-bottom:26px}
        h1{font-size:27px;line-height:1.2;letter-spacing:-.7px;margin:0 0 7px}.muted{color:#748178;font-size:14px;margin:0}
        .grid{display:grid;gap:16px}.cards{grid-template-columns:repeat(4,minmax(0,1fr));margin:24px 0}.card,.panel{background:#fff;border:1px solid #e3e8ee;border-radius:8px;padding:20px;box-shadow:0 1px 3px #1f2d3d14}
        .card-label{font-size:13px;color:#66746b}.card-value{font-size:25px;font-weight:750;margin-top:12px;letter-spacing:-.6px}.positive{color:#15834c}.negative{color:#c2413a}
        .panel{padding:0;overflow:hidden}.panel-head{padding:18px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;border-bottom:1px solid #edf0ed}.panel-head h2{font-size:16px;margin:0}
        .table-wrap{overflow:auto}table{border-collapse:collapse;width:100%;font-size:13px;white-space:nowrap}th,td{text-align:left;padding:13px 18px;border-bottom:1px solid #edf0ed}th{font-size:11px;text-transform:uppercase;letter-spacing:.7px;color:#77827a;background:#fafbfa}tbody tr:last-child td{border-bottom:0}tbody tr:hover td{background:#f6f9fc}
        .badge{display:inline-block;border-radius:99px;padding:5px 9px;font-size:11px;font-weight:700}.badge-income,.badge-active{background:#e5f6eb;color:#147341}.badge-expense{background:#fff0ee;color:#b43e36}.badge-inactive{background:#eef1ef;color:#66746b}
        .button{border:0;border-radius:8px;padding:10px 14px;display:inline-flex;align-items:center;justify-content:center;gap:7px;background:#007bff;color:white;font-family:inherit;font-size:13px;font-weight:600;cursor:pointer;transition:background .15s ease}.button:hover{background:#0069d9}.button-secondary{background:#e9ecef;color:#343a40}.button-secondary:hover{background:#dee2e6}.button-danger{background:#fff0ee;color:#b43e36}.button-small{padding:7px 10px;font-size:12px}
        .actions{display:flex;align-items:center;gap:8px}.inline{display:inline}.toolbar{display:flex;align-items:end;gap:10px;flex-wrap:wrap}
        .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.field{display:flex;flex-direction:column;gap:6px}.field-wide{grid-column:1/-1}label{font-size:13px;font-weight:650;color:#35453a}
        input,select,textarea{width:100%;border:1px solid #d8e1da;border-radius:8px;padding:10px 11px;background:white;color:#1b2920;font-family:inherit;font-size:14px}textarea{min-height:84px;resize:vertical}
        input:focus,select:focus,textarea:focus{outline:2px solid #b8daff;border-color:#4d9bff}.form-actions{display:flex;gap:9px;margin-top:20px}
        .alert{padding:12px 15px;border-radius:8px;margin-bottom:18px;font-size:14px}.alert-success{background:#e5f6eb;color:#155f37}.alert-error{background:#fff0ee;color:#a52e28}
        .errors{margin:5px 0 0;padding-left:18px}.pagination{display:flex;justify-content:space-between;align-items:center;padding:15px 20px;font-size:13px;color:#647168}
        .empty{padding:35px;text-align:center;color:#738078}.filter-panel{padding:16px;margin-bottom:18px}.filter-panel form{display:flex;gap:10px;align-items:end;flex-wrap:wrap}.filter-panel .field{min-width:155px}
        .master-eyebrow{font-size:11px;font-weight:750;letter-spacing:1px;text-transform:uppercase;color:#16857c;margin-bottom:7px}.master-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:16px 18px;border-bottom:1px solid #eaf0ee}.master-search{display:flex;align-items:center;gap:8px;flex:1;max-width:440px}.master-search input{min-width:0;background:#f8fbfa}.master-count{font-size:13px;color:#75847d}.master-table th{background:#f5f8f7;color:#687a73}.master-table td{vertical-align:middle}        .master-person{display:flex;align-items:center;gap:10px;min-width:175px}.master-person-copy{display:grid;gap:3px;white-space:normal}.master-person-copy strong{font-size:13px;color:#243c34}.master-person-copy span{font-size:12px;color:#819088}.master-person-avatar{width:36px;height:36px;flex:none;display:grid;place-items:center;border-radius:11px;background:#e4f2ee;color:#176b61;font-weight:800;object-fit:cover}.master-search button{flex:none}
        .approval-table-wrap{padding:0}.approval-initial{width:36px;height:36px;display:grid;place-items:center;border-radius:50%;background:#e5f3f0;color:#176b61;font-size:14px;font-weight:800}.approval-table td{white-space:normal;min-width:110px}.approval-table td:first-child{min-width:210px}.approval-table td:last-child{min-width:150px}.approval-empty{padding:58px 24px;text-align:center}.approval-empty h2{margin:0 0 7px;font-size:17px}
        .profile-panel{max-width:590px}.profile-layout{display:grid;grid-template-columns:1fr;gap:15px;padding:20px 24px}.profile-photo-side{display:flex;flex-direction:column;align-items:flex-start;text-align:left;gap:10px;padding:0;background:transparent}.profile-photo-preview{width:190px;height:190px;border-radius:4px;object-fit:cover;background:#e0eeeb;color:#176b61}.profile-photo-placeholder{display:grid;place-items:center;font-size:44px;font-weight:800}.profile-photo-side strong{font-size:14px}.profile-photo-side .muted{font-size:12px;line-height:1.5;margin:0}.profile-photo-input{font-size:12px;padding:8px;background:#f3f5f5;max-width:100%}.profile-form .field{margin-bottom:14px}.profile-form input:not([type=file]){background:#f1f4f4;border-color:#e0e6e5}.profile-form-actions{padding:12px 24px;border-top:1px solid #eaf0ee}.profile-form-actions .button{background:#737e83}.profile-form-actions .button:hover{background:#59666b}.profile-section-title{font-size:17px;margin:0 0 17px}
        .registration-topline{align-items:center}.registration-eyebrow,.approval-dialog-eyebrow{font-size:11px;font-weight:750;letter-spacing:1.1px;text-transform:uppercase;color:#23834f;margin-bottom:8px}
        .registration-count{display:flex;align-items:center;gap:12px;padding:10px 16px 10px 10px;border:1px solid #dfece2;border-radius:13px;background:#fff;color:#5e7163;font-size:12px;line-height:1.35}
        .registration-count-number{width:42px;height:42px;display:grid;place-items:center;border-radius:11px;background:#e8f6ec;color:#197443;font-size:20px;font-weight:800}
        .registration-panel{padding:0}.registration-list{display:grid}.registration-card{padding:22px 24px;border-bottom:1px solid #edf1ed}.registration-card:last-child{border-bottom:0}
        .registration-card-header{display:flex;align-items:center;justify-content:space-between;gap:18px}.registration-applicant{display:flex;align-items:center;gap:14px;min-width:0}
        .registration-avatar{width:48px;height:48px;flex:none;display:grid;place-items:center;border-radius:15px;background:linear-gradient(145deg,#e8f6ec,#d4eddb);color:#1a7142;font-size:19px;font-weight:800}
        .registration-name{margin:0 0 4px;font-size:16px;letter-spacing:-.2px}.registration-email{margin:0;color:#77847b;font-size:13px;overflow-wrap:anywhere}
        .registration-approve{min-height:40px;padding:9px 14px;box-shadow:0 3px 8px #1f774729;white-space:nowrap;transition:transform .16s ease,box-shadow .16s ease}
        .registration-approve:hover{transform:translateY(-1px);box-shadow:0 5px 12px #1f774735}.registration-approve svg{width:17px;height:17px}
        .registration-details{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:17px 0 0 62px}
        .registration-detail{min-width:0;padding:10px 12px;border:1px solid #edf1ed;border-radius:10px;background:#fafcfb}
        .registration-detail span{display:block;margin-bottom:5px;color:#859087;font-size:10px;font-weight:700;letter-spacing:.65px;text-transform:uppercase}
        .registration-detail strong{display:block;color:#34433a;font-size:12px;font-weight:600;line-height:1.45;overflow-wrap:anywhere;white-space:normal}
        .registration-empty{padding:58px 24px;text-align:center}.registration-empty-icon{width:58px;height:58px;display:grid;place-items:center;margin:0 auto 17px;border-radius:18px;background:#eaf6ed;color:#28804f}
        .registration-empty-icon svg{width:30px;height:30px}.registration-empty h2{margin:0 0 7px;font-size:17px}.registration-empty .muted{font-size:13px}
        .approval-dialog{width:min(460px,calc(100vw - 32px));max-width:none;padding:0;border:1px solid #e8eee9;border-radius:20px;background:#fff;color:#17211b;box-shadow:0 24px 80px #102e1d40}
        .approval-dialog[open]{animation:approval-dialog-in .18s ease-out}.approval-dialog::backdrop{background:#10231980;backdrop-filter:blur(3px)}
        .approval-dialog-content{padding:29px}.approval-dialog-icon{width:52px;height:52px;display:grid;place-items:center;margin-bottom:19px;border-radius:16px;background:linear-gradient(145deg,#e8f6ec,#d8f0df);color:#1b7846}
        .approval-dialog-icon svg{width:29px;height:29px}.approval-dialog-eyebrow{margin-bottom:7px}.approval-dialog h2{margin:0;font-size:23px;letter-spacing:-.55px}
        .approval-dialog-copy{margin:9px 0 18px;color:#728076;font-size:14px;line-height:1.6}
        .approval-dialog-person{display:flex;align-items:center;gap:11px;padding:12px;border:1px solid #e8eee9;border-radius:12px;background:#f8fbf8}
        .approval-person-avatar{width:38px;height:38px;flex:none;display:grid;place-items:center;border-radius:11px;background:#e8f1ea;color:#427153}
        .approval-person-avatar svg{width:21px;height:21px}.approval-person-copy{display:grid;gap:3px;min-width:0}
        .approval-person-copy strong{font-size:13px;overflow-wrap:anywhere}.approval-person-copy span{color:#77847b;font-size:12px;overflow-wrap:anywhere}
        .approval-dialog-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:22px}.approval-dialog-actions .button{min-height:40px}
        .approval-dialog-actions .button:focus-visible,.registration-approve:focus-visible{outline:3px solid #9de0b0;outline-offset:3px}
        .confirmation-danger-icon,.confirmation-danger-avatar{background:#fff0ee;color:#b43e36}.confirmation-danger-eyebrow{color:#b43e36}
        .approval-dialog-actions .button-danger:hover{background:#fee4df;box-shadow:0 4px 10px #b43e3625}
        @keyframes approval-dialog-in{from{opacity:0;transform:translateY(8px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
        .login-page{min-height:100vh;display:grid;place-items:center;padding:20px;background:linear-gradient(145deg,#e8f4eb,#f5f7f5)}.login-card{width:min(420px,100%);background:#fff;border:1px solid #e1e9e3;border-radius:16px;padding:32px;box-shadow:0 12px 40px #183e2917}.login-card .brand{padding:0 0 22px;color:#123d2b}
        @media(max-width:900px){.shell{grid-template-columns:1fr}.sidebar{padding:14px;display:block;position:static;height:auto;overflow:visible}.brand{padding:6px 8px 12px}.nav-label{display:none}.nav-link{display:inline-block;margin:2px}.nav-group{display:inline-block;vertical-align:top}.nav-group summary{display:flex;gap:10px}.nav-submenu{position:absolute;z-index:5;min-width:190px;padding:6px;background:#153b40;border-radius:10px;box-shadow:0 12px 24px #102e1d40}.cards{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:700px){.registration-card{padding:19px 16px}.registration-card-header{align-items:flex-start;flex-direction:column}.registration-details{margin-left:0}.registration-approve{width:100%}}
        @media(max-width:560px){main{padding:0 14px 36px}.app-topbar{margin-left:-14px;margin-right:-14px;margin-bottom:22px;padding:0 14px;gap:10px}.account-menu-trigger{gap:6px}.account-menu-trigger .user-avatar{width:34px;height:34px}.account-menu-popover{width:min(205px,calc(100vw - 28px))}.cards{gap:10px}.card{padding:15px}.card-value{font-size:20px}.form-grid{grid-template-columns:1fr}.field-wide{grid-column:auto}.topline{align-items:center}.registration-topline{align-items:flex-start}.registration-count{gap:8px;padding:7px 10px 7px 7px}.registration-count-number{width:34px;height:34px;font-size:17px}.registration-details{grid-template-columns:repeat(2,minmax(0,1fr))}.approval-dialog-content{padding:24px}.approval-dialog-actions{flex-direction:column-reverse}.approval-dialog-actions .button{width:100%}h1{font-size:23px}.profile-layout{grid-template-columns:1fr;padding:18px}.profile-photo-preview{width:190px;height:190px}.master-search{max-width:none}.master-toolbar{align-items:stretch}}
    </style>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#1c2b3a;background:#f4f7fb;font-synthesis:none}
        body{min-height:100vh;background:#f4f7fb;color:#1c2b3a;line-height:1.55}
        .shell{grid-template-columns:258px minmax(0,1fr)}
        .sidebar{z-index:15;background:linear-gradient(180deg,#122b40 0%,#183c50 100%);padding:22px 15px;box-shadow:8px 0 24px #102a3b0b}
        .brand{display:block;margin:0 6px 22px;padding:5px 10px 19px;border-bottom:1px solid #ffffff1c;color:#f5fbff;font-size:23px;letter-spacing:-.7px}
        .brand span{color:#74dfc2}
        .nav-label{margin:16px 0 7px;padding:0 12px;color:#91acbd;font-size:10px;font-weight:750;letter-spacing:1.1px;text-transform:uppercase}
        .nav-link{position:relative;display:flex;align-items:center;min-height:42px;margin:3px 0;padding:10px 13px;border-radius:10px;color:#c5d5df;font-size:13px;font-weight:550;transition:background .18s ease,color .18s ease,transform .18s ease}
        .nav-link:hover{background:#ffffff12;color:#fff;transform:translateX(2px)}
        .nav-link.active{background:#ffffff18;color:#fff;box-shadow:inset 3px 0 #6fe0bd}
        .nav-link:focus-visible,.button:focus-visible,.account-menu-trigger:focus-visible,.account-menu-item:focus-visible{outline:3px solid #86ddc6;outline-offset:2px}
        .nav-group{margin:3px 0}
        .nav-group summary{min-height:42px;padding:10px 13px;border-radius:10px;background:transparent;color:#c5d5df;font-weight:550}
        .nav-group summary:hover,.nav-group[open] summary{background:#ffffff12;color:#fff}
        .nav-submenu{padding:4px 0 3px 9px}
        .nav-submenu .nav-link{min-height:38px;padding:8px 12px}
        .nav-submenu .nav-link.active{background:#ffffff18}
        main{padding:0 clamp(22px,3.5vw,48px) 52px}
        .app-topbar{position:sticky;top:0;z-index:12;min-height:72px;margin:0 calc(clamp(22px,3.5vw,48px) * -1) 34px;padding:0 clamp(22px,3.5vw,48px);border-color:#e8edf3;background:#ffffffed;backdrop-filter:blur(14px)}
        .account-menu-trigger{gap:10px;color:#24374a;font-size:13px}
        .account-menu-trigger .user-avatar{width:40px;height:40px;border:2px solid #fff;box-shadow:0 0 0 1px #dce5eb,0 3px 8px #132f4214}
        .account-menu-popover{border-color:#e5ebf0;border-radius:14px;box-shadow:0 18px 42px #102a3b20}
        .account-menu-item{min-height:42px;border-radius:9px}
        .topline{align-items:center;gap:20px;margin-bottom:24px}
        h1{color:#172b3d;font-size:clamp(24px,2.4vw,31px);font-weight:750;letter-spacing:-.8px}
        .muted{color:#718091;line-height:1.55}
        .grid{gap:18px}
        .cards{margin:22px 0}
        .card,.panel{border:1px solid #e6ecf2;border-radius:16px;background:#fff;box-shadow:0 5px 18px #18344d08}
        .card{padding:21px}
        .card-label{color:#718091;font-size:12px;font-weight:650}
        .card-value{margin-top:8px;color:#1c2b3a;font-size:clamp(20px,2vw,27px);font-weight:750;letter-spacing:-.6px;overflow-wrap:anywhere}
        .positive{color:#16845b}.negative{color:#d34f58}
        .panel-head{padding:19px 22px;border-bottom-color:#edf1f5}
        .panel-head h2{color:#23374a;font-size:15px;font-weight:700}
        .table-wrap{max-width:100%;overscroll-behavior-x:contain}
        table{font-size:13px}
        th,td{padding:14px 17px;border-bottom-color:#edf1f5}
        th{background:#f8fafc;color:#778697;font-size:10px;font-weight:750;letter-spacing:.65px}
        tbody tr:hover td{background:#f8fbfd}
        .badge{padding:5px 10px;font-size:11px;font-weight:700;letter-spacing:.1px}
        .badge-income,.badge-active,.badge-paid{background:#e8f7f0;color:#13754e}
        .badge-expense{background:#fff0ef;color:#bf414a}
        .badge-inactive,.badge-pending{background:#f0f3f6;color:#67788a}
        .button{min-height:40px;padding:9px 15px;border-radius:10px;background:#1769aa;box-shadow:0 2px 5px #1769aa18;font-size:13px;font-weight:650;transition:transform .16s ease,background .16s ease,box-shadow .16s ease}
        .button:hover{background:#125b95;box-shadow:0 5px 12px #1769aa24;transform:translateY(-1px)}
        .button-secondary{background:#edf3f7;color:#344a5d;box-shadow:none}
        .button-secondary:hover{background:#e2ebf1;color:#20384d;box-shadow:none}
        .button-danger{background:#fff0ef;color:#bd4148;box-shadow:none}
        .button-danger:hover{background:#ffe5e3;color:#a9323a;box-shadow:none}
        .button-small{min-height:34px;padding:7px 11px}
        .form-grid{gap:18px}
        .field{gap:7px}
        label{color:#34495b;font-size:12px;font-weight:700}
        input,select,textarea{min-height:42px;padding:10px 12px;border-color:#dbe4eb;border-radius:10px;background:#fff;color:#203447;font-size:13px;transition:border-color .15s ease,box-shadow .15s ease}
        textarea{min-height:100px}
        input:focus,select:focus,textarea:focus{outline:none;border-color:#5b9fd2;box-shadow:0 0 0 3px #1769aa1c}
        input[type=checkbox],input[type=radio]{width:auto;min-height:0;accent-color:#1769aa}
        .form-actions{gap:10px;margin-top:22px}
        .alert{padding:14px 17px;border:1px solid transparent;border-radius:12px;box-shadow:0 3px 10px #18344d08}
        .alert-success{border-color:#d3eee0;background:#eef9f3;color:#176b49}
        .alert-error{border-color:#f5d9d8;background:#fff4f3;color:#a73d43}
        .pagination{gap:16px;padding:16px 20px}
        .pagination nav{display:flex;align-items:center;gap:4px}
        .pagination nav a,.pagination nav span[aria-current] span{display:inline-flex;min-width:34px;min-height:34px;align-items:center;justify-content:center;border-radius:8px}
        .pagination nav a{color:#40566a}
        .pagination nav a:hover,.pagination nav span[aria-current] span{background:#eaf3f9;color:#1769aa}
        .empty{padding:48px 24px;color:#788898}
        .filter-panel{padding:18px;margin-bottom:18px}
        .filter-panel form{gap:12px}
        .filter-panel .field{min-width:170px}
        .master-toolbar{padding:17px 20px;border-bottom-color:#edf1f5}
        .master-search{max-width:520px}
        .master-search input{background:#f9fbfd}
        .master-count{color:#738395;font-size:12px}
        .master-table th{background:#f8fafc;color:#718193}
        .master-table td{vertical-align:middle}
        .master-person-copy strong{color:#263d51;font-size:13px}
        .master-person-copy span{color:#8291a0}
        .master-person-avatar{border-radius:12px;background:#e8f2f7;color:#226b91}
        .registration-count{border-color:#e2eaf0;border-radius:14px;box-shadow:0 4px 12px #18344d08}
        .registration-count-number{border-radius:12px;background:#e8f4fa;color:#1769aa}
        .registration-detail{border-color:#e8eef3;border-radius:12px;background:#f9fbfd}
        .registration-detail strong{color:#34495b}
        .approval-dialog{border-color:#e4ebf1;border-radius:20px;box-shadow:0 24px 80px #102a3b38}
        .approval-dialog-content{padding:30px}
        .approval-dialog-icon{background:#e8f4fa;color:#1769aa}
        .approval-dialog-eyebrow{color:#1769aa}
        .approval-dialog-person{border-color:#e6edf2;border-radius:13px;background:#f8fafc}
        .approval-dialog-actions .button{min-height:42px}
        .profile-panel{max-width:640px}
        .profile-layout{gap:18px;padding:22px 26px}
        .profile-photo-preview{border-radius:14px;background:#edf3f7}
        .profile-form input:not([type=file]){background:#fff;border-color:#dbe4eb}
        .profile-form-actions{padding:14px 26px;border-top-color:#edf1f5}
        .profile-form-actions .button{background:#1769aa}
        .profile-form-actions .button:hover{background:#125b95}
        .stat-card{position:relative;min-width:0;overflow:hidden;padding:22px;border:1px solid #e4ebf2;border-radius:16px;color:#24384a;box-shadow:0 5px 18px #18344d08}
        .stat-card:after{position:absolute;right:-20px;bottom:-38px;width:120px;height:120px;border:20px solid currentColor;border-radius:50%;content:"";opacity:.055;pointer-events:none}
        .stat-card .stat-label{margin:0;color:#6d7f90;font-size:12px;font-weight:700}
        .stat-card .stat-value{margin-top:12px;font-size:clamp(20px,2vw,28px);font-weight:750;letter-spacing:-.6px;overflow-wrap:anywhere}
        .stat-info{background:#f0f8fc;color:#176b91}
        .stat-success{background:#eff9f3;color:#16744e}
        .stat-warning{background:#fff8e9;color:#a56a0a}
        .stat-danger{background:#fff2f1;color:#be454b}
        .stat-card .stat-label{color:#627487}
        .dashboard-stat-grid{grid-template-columns:repeat(4,minmax(0,1fr));margin:0 0 22px}
        .dashboard-stat-grid .stat-card{min-height:132px}
        .table-wrap table.dataTable{border-collapse:collapse!important}
        .dataTables_wrapper{padding:16px!important;color:#66798c;font-size:12px}
        .dataTables_wrapper .dataTables_filter input,.dataTables_wrapper .dataTables_length select{min-height:36px;margin-left:7px;padding:6px 10px;border:1px solid #dbe4eb;border-radius:9px;background:#fff}
        .dataTables_wrapper .dataTables_paginate .paginate_button{border-radius:8px!important}
        .dataTables_wrapper .dataTables_paginate .paginate_button.current{border-color:#dceaf4!important;background:#eaf3f9!important;color:#1769aa!important}
        .payment-row-late td{background:#fffafa}
        .payment-row-late td:first-child{box-shadow:inset 3px 0 #d34f58}
        .payment-summary{grid-template-columns:repeat(3,minmax(0,1fr));margin:0 0 20px}
        .payment-summary-card{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:78px;padding:17px 19px;transition:border-color .16s ease,box-shadow .16s ease,transform .16s ease}
        .payment-summary-card:hover{border-color:#b9d8e9;box-shadow:0 8px 20px #18344d12;transform:translateY(-1px)}
        .payment-summary-card.is-selected{border-color:#7eb9d5;box-shadow:0 0 0 3px #1769aa12}
        .payment-summary-card .card-value{margin:0;font-size:23px}
        .payment-category{margin:2px 0 5px;font-size:12px}
        .badge-iuran{margin-top:5px;background:#eaf3f9;color:#1769aa}
        dialog::backdrop{background:#152b3c80;backdrop-filter:blur(3px)}
        @media(max-width:1100px){
            .shell{grid-template-columns:230px minmax(0,1fr)}
            .dashboard-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:900px){
            .shell{grid-template-columns:minmax(0,1fr)}
            .sidebar{position:relative;display:flex;flex-direction:row;align-items:center;gap:5px;height:auto;min-height:0;padding:12px 16px;overflow:visible}
            .brand{width:100%;margin:0 3px 5px;padding:3px 7px 10px}
            .nav-label{display:none}
            .nav-link{display:inline-flex;min-height:38px;margin:2px;padding:8px 10px}
            .nav-group{display:inline-block;vertical-align:top}
            .nav-group summary{min-height:38px;padding:8px 10px}
            .nav-submenu{position:absolute;z-index:20;min-width:195px;padding:7px;border:1px solid #ffffff1c;border-radius:12px;background:#15364b;box-shadow:0 12px 24px #102a3b40}
            main{padding-right:clamp(18px,3vw,32px);padding-left:clamp(18px,3vw,32px)}
            .app-topbar{margin-right:calc(clamp(18px,3vw,32px) * -1);margin-left:calc(clamp(18px,3vw,32px) * -1);padding-right:clamp(18px,3vw,32px);padding-left:clamp(18px,3vw,32px)}
        }
        @media(max-width:640px){
            .sidebar{gap:3px;padding:10px 12px}
            .nav-link,.nav-group summary{font-size:12px}
            .topline{align-items:flex-start;flex-direction:column;margin-bottom:19px}
            .topline>.button,.topline>.actions{width:100%}
            .topline>.actions .button{flex:1}
            .dashboard-stat-grid{gap:10px}
            .stat-card{min-height:116px;padding:16px}
            .stat-card .stat-value{font-size:clamp(16px,5vw,22px)}
            .payment-summary{grid-template-columns:1fr}
            .payment-summary-card{min-height:66px}
            .filter-panel form{align-items:stretch}
            .filter-panel .field{min-width:calc(50% - 8px);flex:1}
            .filter-panel form>.button,.filter-panel form>a.button{flex:1}
            .master-toolbar{align-items:stretch}
            .master-search{max-width:none;flex-wrap:wrap}
            .master-search input{flex:1 1 100%}
            .master-count{align-self:center}
            .pagination{align-items:flex-start;flex-direction:column}
            .registration-card{padding:18px}
            .registration-details{grid-template-columns:repeat(2,minmax(0,1fr))}
            .registration-dialog-content,.approval-dialog-content{padding:23px}
            .profile-layout{padding:18px}
            .profile-form-actions{padding:13px 18px}
            .account-menu-popover{max-width:calc(100vw - 24px)}
        }
        @media(max-width:380px){
            main{padding-right:12px;padding-left:12px}
            .app-topbar{margin-right:-12px;margin-left:-12px;padding-right:12px;padding-left:12px}
            .sidebar{padding-right:8px;padding-left:8px}
            .nav-link,.nav-group summary{padding-right:8px;padding-left:8px}
            .dashboard-stat-grid{grid-template-columns:1fr}
        }
        @media(prefers-reduced-motion:reduce){
            *,*::before,*::after{scroll-behavior:auto!important;animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}
        }
    </style>
@stack('styles')
</head>
<body>
<div class="shell">
    @if (auth()->user()->isAdmin())
        @include('admin.layout.sidebar')
    @else
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}">Kas<span>RT</span></a>
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
            @if (auth()->user()->resident_id)
                <div class="nav-label">Transparansi</div>
                <a class="nav-link {{ request()->routeIs('laporan.arus-kas') ? 'active' : '' }}" href="{{ route('laporan.arus-kas') }}">Laporan kas</a>
                <a class="nav-link {{ request()->routeIs('pembayaran.*') ? 'active' : '' }}" href="{{ route('pembayaran.index') }}">Iuran &amp; Pembayaran</a>
                <div class="nav-label">Informasi</div>
                <a class="nav-link {{ request()->routeIs('info-rt.*') ? 'active' : '' }}" href="{{ route('info-rt.index') }}">Pengumuman RT</a>
                <a class="nav-link {{ request()->routeIs('pembayaran.tahunan') ? 'active' : '' }}" href="{{ route('pembayaran.tahunan') }}">Rekap Iuran Tahunan</a>
                <a class="nav-link {{ request()->routeIs('saran.*') ? 'active' : '' }}" href="{{ route('saran.index') }}">Kontak &amp; Saran</a>
            @endif
        </aside>
    @endif
    <main>
        <header class="app-topbar">
            <details class="account-menu">
                <summary class="account-menu-trigger">
                    @if (auth()->user()->profile_photo_path)
                        <img class="user-avatar" data-profile-photo src="{{ asset('storage/'.ltrim(auth()->user()->profile_photo_path, '/')) }}" alt="">
                        <span class="user-avatar user-avatar-placeholder" data-profile-fallback aria-hidden="true" hidden>{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    @else
                        <span class="user-avatar user-avatar-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    @endif
                    <span>{{ auth()->user()->isAdmin() ? 'Admin' : auth()->user()->name }}</span>
                </summary>
                <div class="account-menu-popover">
                    <a class="account-menu-item" href="{{ route('akun.edit') }}">
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 10a3.3 3.3 0 1 0 0-6.6A3.3 3.3 0 0 0 10 10Zm0 1.7c-3.5 0-6.3 1.8-6.3 4v.9h12.6v-.9c0-2.2-2.8-4-6.3-4Z"/></svg>
                        Profil Saya
                    </a>
                    <a class="account-menu-item" href="{{ route('akun.edit') }}#password">
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.5 8V6.4a4.5 4.5 0 0 1 9 0V8h.8c.7 0 1.2.5 1.2 1.2v6.2c0 .7-.5 1.2-1.2 1.2h-10c-.7 0-1.2-.5-1.2-1.2V9.2C4.1 8.5 4.6 8 5.3 8h.2Zm1.8 0h5.4V6.4a2.7 2.7 0 0 0-5.4 0V8Z"/></svg>
                        Ganti Password
                    </a>
                    <div class="account-menu-divider" role="separator"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="account-menu-item" type="submit">
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M8.2 3.2h-4A1.2 1.2 0 0 0 3 4.4v11.2a1.2 1.2 0 0 0 1.2 1.2h4v-1.9h-3.3V5.1h3.3V3.2Zm4.5 2.1-1.3 1.3 2.4 2.5H7.4v1.8h6.4l-2.4 2.5 1.3 1.3 4.7-4.7-4.7-4.7Z"/></svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </details>
        </header>
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="alert alert-error"><strong>Periksa kembali data yang dimasukkan.</strong><ul class="errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if ($unpaidPaymentCount > 0)
            <div class="alert alert-error" role="alert" aria-live="assertive">
                Ada {{ $unpaidPaymentCount }} transaksi yang belum lunas. Peringatan muncul segera setelah tagihan dibuat dan tetap tampil sampai pembayaran lunas.
                <a href="{{ route('pembayaran.index') }}" style="font-weight:700;text-decoration:underline">Bayar transaksi</a>.
            </div>
        @endif
        @yield('content')
    </main>
</div>
<script>
    document.querySelectorAll('dialog[data-confirmation-dialog]').forEach((dialog) => {
        if (typeof dialog.showModal !== 'function') {
            return;
        }

        let activeForm = null;
        let activeSubmitter = null;

        document.querySelectorAll('[data-confirmation-form]').forEach((form) => {
            if (form.dataset.confirmationForm !== dialog.dataset.confirmationDialog) {
                return;
            }

            form.addEventListener('submit', (event) => {
                if (form.dataset.confirmationConfirmed === 'true') {
                    delete form.dataset.confirmationConfirmed;

                    return;
                }

                event.preventDefault();
                activeForm = form;
                activeSubmitter = event.submitter || form.querySelector('[type="submit"]');

                const name = dialog.querySelector('[data-confirmation-name]');
                const detail = dialog.querySelector('[data-confirmation-detail]');

                if (name) {
                    name.textContent = form.dataset.confirmationName || '';
                }

                if (detail) {
                    detail.textContent = form.dataset.confirmationDetail || '';
                }

                dialog.showModal();
            });
        });

        dialog.querySelector('[data-confirmation-cancel]').addEventListener('click', () => dialog.close());
        dialog.querySelector('[data-confirmation-submit]').addEventListener('click', () => {
            if (!activeForm) {
                return;
            }

            const form = activeForm;
            activeForm = null;
            form.dataset.confirmationConfirmed = 'true';
            form.requestSubmit();
        });
        dialog.addEventListener('close', () => {
            activeForm = null;
            activeSubmitter?.focus();
            activeSubmitter = null;
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });
</script>
<script>
    document.querySelectorAll('img[data-profile-photo]').forEach((photo) => {
        const showFallback = () => {
            photo.hidden = true;
            const fallback = photo.parentElement.querySelector('[data-profile-fallback]');
            if (fallback) {
                fallback.hidden = false;
            }
        };

        photo.addEventListener('error', showFallback);
        if (photo.complete && photo.naturalWidth === 0) {
            showFallback();
        }
    });
</script>
@stack('scripts')
</body>
</html>
