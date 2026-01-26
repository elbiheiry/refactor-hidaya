<div class="sidebar sidebar-style-2">
    <div class="sidebar-wrapper scrollbar scrollbar-inner">
        <div class="sidebar-content">
            <div class="user">
                <div class="avatar-sm float-left mr-2">
                    <img src="{{ Auth::guard('admin')->user()->profile_picture }}" class="avatar-img rounded-circle"
                        alt="{{ Auth::guard('admin')->user()->name }}">
                </div>
                <div class="info">
                    <a data-toggle="collapse" href="#collapseExample" aria-expanded="true">
                        <span>
                            {{ Auth::guard('admin')->user()->name }}
                            <span class="user-level"> {{ Auth::guard('admin')->user()->roles->first()->display_name ?? 'Admin' }}</span>
                            <!-- <span class="caret"></span> -->
                        </span>
                    </a>
                    <div class="clearfix"></div>
                </div>
            </div>

            <ul class="nav nav-primary">
                @can('view-dashboard')
                <li class="nav-item {{ Request::is('admin/dashboard') || Request::is('admin') ? 'active' : '' }}">
                    <a href="{!! userUrl('dashboard') !!}" href="#dashboard" class="collapsed" aria-expanded="false">
                        <i class="fas fa-home"></i>
                        <p>{{ __('admin_lang.dashboard') }}</p>
                        <!--span class="caret"></span-->
                    </a>
                </li>
                @endcan
                <li class="nav-section">
                    <span class="sidebar-mini-icon">
                        <i class="fa fa-ellipsis-h"></i>
                    </span>
                    <h4 class="text-section">{{ __('admin_lang.components') }}</h4>
                </li>
                {{-- Show all menu items for authenticated admins --}}
                @can('view-user')
                <li
                    class="nav-item {{ Request::is('admin/problem_type') || Request::is('admin/problem_type/*') || Request::is('admin/user') || Request::is('admin/user/*') ? 'active' : '' }}">
                    <a data-toggle="collapse" href="#base">
                        <i class="fas fa-users"></i>
                        <p>{{ __('admin_lang.manage') . ' ' . __('admin_lang.user') }}</p>
                        <span class="caret"></span>
                    </a>

                        <div class="collapse {{ Request::is('admin/problem_type') || Request::is('admin/problem_type/*') || Request::is('admin/user') || Request::is('admin/user/*') ? 'show' : '' }}"
                            id="base">
                            <ul class="nav nav-collapse ">
                                <li>
                                    <a href="{{ routeUser('user.index') }}">
                                        <span
                                            class="sub-item">{{ Illuminate\Support\Str::plural(__('admin_lang.user')) }}</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                @endcan

                    {{-- <li class="nav-item {{ Request::is('admin/country') || Request::is('admin/country/*') || Request::is('admin/region') || Request::is('admin/region/*') || Request::is('admin/city') || Request::is('admin/city/*') || Request::is('admin/setting') || Request::is('admin/setting/*') ? 'active' : '' }}">
                    <a data-toggle="collapse" href="#base4">
                        <i class="fas fa-cog"></i>
                        <p>{{\Illuminate\Support\Str::plural(__('admin_lang.setting')) }}</p>
                        <span class="caret"></span>
                    </a>
                    <div class="collapse {{ Request::is('admin/country') || Request::is('admin/country/*') || Request::is('admin/region') || Request::is('admin/region/*') || Request::is('admin/city') || Request::is('admin/city/*') || Request::is('admin/setting') || Request::is('admin/setting/*') ? 'show' : '' }}" id="base4">
                        <ul class="nav nav-collapse ">
                            
                            <li>
                                <a href="{{ routeUser('country.index') }}">
                                    <span class="sub-item">{{__('admin_lang.country') }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ routeUser('setting.index') }}">
                                    <span class="sub-item">{{__('admin_lang.setting') }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ routeUser('region.index') }}">
                                    <span class="sub-item">{{__('admin_lang.region') }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ routeUser('city.index') }}">
                                    <span class="sub-item">{{__('admin_lang.city') }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li> --}}
                    @canany(['view-dua-category', 'view-dua-subcategory'])
                    <li
                        class="nav-item {{ Request::is('admin/dua_category') || Request::is('admin/dua_category/*') || Request::is('admin/dua_subcategory') || Request::is('admin/dua_subcategory/*') ? 'active' : '' }}">
                        <a data-toggle="collapse" href="#basedua">
                            <i class="fas fa-file"></i>
                            <p>{{ __('admin_lang.manage') . ' ' . __('admin_lang.dua') }}</p>
                            <span class="caret"></span>
                        </a>
                        <div class="collapse {{ Request::is('admin/dua_category') || Request::is('admin/dua_category/*') || Request::is('admin/dua_subcategory') || Request::is('admin/dua_subcategory/*') ? 'show' : '' }}"
                            id="basedua">
                            <ul class="nav nav-collapse ">
                                @can('view-dua-category')
                                <li>
                                    <a href="{{ routeUser('dua_category.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.dua_category') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('view-dua-subcategory')
                                <li>
                                    <a href="{{ routeUser('dua_subcategory.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.dua_subcategory') }}</span>
                                    </a>
                                </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                    @endcanany
                    <!-- <li class="nav-item {{ Request::is('admin/athkar_category') || Request::is('admin/athkar_category/*') || Request::is('admin/athkar_subcategory') || Request::is('admin/athkar_subcategory/*') ? 'active' : '' }}">
                    <a data-toggle="collapse" href="#baseathkar">
                        <i class="fas fa-file"></i>
                        <p>{{ __('admin_lang.manage') . ' ' . __('admin_lang.athkar') }}</p>
                        <span class="caret"></span>
                    </a>
                    <div class="collapse {{ Request::is('admin/athkar_category') || Request::is('admin/athkar_category/*') || Request::is('admin/athkar_subcategory') || Request::is('admin/athkar_subcategory/*') ? 'show' : '' }}" id="baseathkar">
                        <ul class="nav nav-collapse ">
                            <li>
                                <a href="{{ routeUser('athkar_category.index') }}">
                                    <span class="sub-item">{{ __('admin_lang.athkar_category') }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ routeUser('athkar_subcategory.index') }}">
                                    <span class="sub-item">{{ __('admin_lang.athkar_subcategory') }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li> -->

                    @canany(['view-athkar-category', 'view-athkar-subcategory'])
                    <li
                        class="nav-item {{ Request::is('admin/athkar_category') ||
                        Request::is('admin/athkar_category/*') ||
                        Request::is('admin/athkar_subcategory/*') ||
                        Request::is('admin/athkar_subcategory/*')
                            ? 'active'
                            : '' }}">
                        <a data-toggle="collapse" href="#athkar">
                            <i class="fas fa-file"></i>
                            <p>{{ __('admin_lang.manage') . ' ' . __('admin_lang.athkar') }}</p>
                            <span class="caret"></span>
                        </a>
                        <div class="collapse {{ Request::is('admin/athkar_category') || Request::is('admin/athkar_category/*') || Request::is('admin/athkar_subcategory') || Request::is('admin/athkar_subcategory/*') ? 'show' : '' }}"
                            id="athkar">
                            <ul class="nav nav-collapse ">

                                @can('view-athkar-category')
                                <li>
                                    <a href="{{ routeUser('athkar_category.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.athkar_category') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('view-athkar-subcategory')
                                <li>
                                    <a href="{{ routeUser('athkar_subcategory.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.athkar_subcategory') }}</span>
                                    </a>
                                </li>
                                @endcan

                            </ul>
                        </div>
                    </li>
                    @endcanany
                    @canany(['view-music-album', 'view-album-banner', 'view-song'])
                    <li
                        class="nav-item {{ Request::is('admin/music_album') ||
                        Request::is('admin/music_album/*') ||
                        Request::is('admin/album_banner') ||
                        Request::is('admin/album_banner/*') ||
                        Request::is('admin/song') ||
                        Request::is('admin/song/*')
                            ? 'active'
                            : '' }}">
                        <a data-toggle="collapse" href="#anasheed">
                            <i class="fas fa-file"></i>
                            <p>{{ __('admin_lang.manage') . ' ' . __('admin_lang.anasheed') }}</p>
                            <span class="caret"></span>
                        </a>
                        <div class="collapse {{ Request::is('admin/music_album') || Request::is('admin/music_album/*') || Request::is('admin/album_banner') || Request::is('admin/album_banner/*') || Request::is('admin/song') || Request::is('admin/song/*') ? 'show' : '' }}"
                            id="anasheed">
                            <ul class="nav nav-collapse ">

                                @can('view-music-album')
                                <li>
                                    <a href="{{ routeUser('music_album.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.music_album') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('view-album-banner')
                                <li>
                                    <a href="{{ routeUser('album_banner.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.top_pics') }}</span>
                                    </a>
                                </li>
                                @endcan

                                @can('view-song')
                                <li>
                                    <a href="{{ routeUser('song.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.songs') }}</span>
                                    </a>
                                </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                    @endcanany
                    @canany(['view-chapter', 'view-verse', 'view-reciter-chapter', 'view-reciter-verse'])
                    <li
                        class="nav-item {{ Request::is('admin/chapter') ||
                        Request::is('admin/chapter/*') ||
                        Request::is('admin/verse') ||
                        Request::is('admin/verse/*') ||
                        Request::is('admin/reciter_verse') ||
                        Request::is('admin/reciter_verse/*') ||
                        Request::is('admin/reciter_chapter') ||
                        Request::is('admin/reciter_chapter/*')
                            ? 'active'
                            : '' }}">
                        <a data-toggle="collapse" href="#quran">
                            <i class="fas fa-file"></i>
                            <p>{{ __('admin_lang.manage') . ' ' . __('admin_lang.quran') }}</p>
                            <span class="caret"></span>
                        </a>
                        <div class="collapse {{ Request::is('admin/chapter') || Request::is('admin/chapter/*') || Request::is('admin/verse') || Request::is('admin/verse/*') || Request::is('admin/reciter_verse') || Request::is('admin/reciter_verse/*') || Request::is('admin/reciter_chapter') || Request::is('admin/reciter_chapter/*') ? 'show' : '' }}"
                            id="quran">
                            <ul class="nav nav-collapse ">

                                @can('view-chapter')
                                <li>
                                    <a href="{{ routeUser('chapter.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.chapters') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('view-reciter-chapter')
                                <li>
                                    <a href="{{ routeUser('reciter_chapter.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.reciter_chapter') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('view-verse')
                                <li>
                                    <a href="{{ routeUser('verse.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.verses') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('view-reciter-verse')
                                <li>
                                    <a href="{{ routeUser('reciter_verse.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.reciter_verse') }}</span>
                                    </a>
                                </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                    @endcanany

                    @canany(['view-channel', 'view-timeslot'])
                    <li
                        class="nav-item {{ Request::is('admin/station') ||
                        Request::is('admin/station/*') ||
                        Request::is('admin/playlist') ||
                        Request::is('admin/playlist/*') ||
                        Request::is('admin/music') ||
                        Request::is('admin/music/*') || 
                        Request::is('admin/channel/*') ||
                        Request::is('admin/channel')
                            ? 'active'
                            : '' }}">
                        <a data-toggle="collapse" href="#radio">
                            <i class="fas fa-file"></i>
                            <p>{{ __('admin_lang.manage') . ' ' . __('admin_lang.radio') }}</p>
                            <span class="caret"></span>
                        </a>
                        <div class="collapse {{Request::is('admin/channel/*') || Request::is('admin/channel') || Request::is('admin/station') || Request::is('admin/station/*') || Request::is('admin/playlist') || Request::is('admin/playlist/*') || Request::is('admin/timeslots') || Request::is('admin/timeslots/*') ? 'show' : '' }}"
                            id="radio">
                            <ul class="nav nav-collapse ">

                                <!-- <li>
                                <a href="{{ routeUser('station.index') }}">
                                    <span class="sub-item">{{ __('admin_lang.station') }}</span>
                                </a>
                            </li> -->
                                {{-- <li>
                                    <a href="{{ routeUser('playlist.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.playlist') }}</span>
                                    </a>
                                </li>     --}}
                                @can('view-channel')
                                <li>
                                    <a href="{{ routeUser('channel.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.channel') }}</span>
                                    </a>
                                </li>
                                @endcan
                                <!-- <li>
                                <a href="{{ routeUser('music.index') }}">
                                    <span class="sub-item">{{ __('admin_lang.music') }}</span>
                                </a>
                            </li> -->
                                @can('view-timeslot')
                                <li>
                                    <a href="{{ routeUser('timeslots.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.timeslots') }}</span>
                                    </a>
                                </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                    @endcanany


                    {{-- <li @class([
                        'nav-item',
                        'active' => Request::is(
                            'admin/video-albums',
                            'admin/video-albums/*',
                            'admin/kids-videos',
                            'admin/kids-videos/*'),
                    ])>
                        <a data-toggle="collapse" href="#kvideos">
                            <i class="fas fa-video"></i>
                            <p>{{ __('admin_lang.manage') . ' ' . __('admin_lang.kids-videos') }}</p>
                            <span class="caret"></span>
                        </a>
                        <div class="collapse {{ Request::is('admin/video-albums', 'admin/video-albums/*', 'admin/kids-videos', 'admin/kids-videos/*') ? 'show' : '' }}" id="kvideos">
                            <ul class="nav nav-collapse ">
                                <li>
                                    <a href="{{ routeUser('video-albums.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.video-albums') }}</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ routeUser('kids-videos.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.kids-videos') }}</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li> --}}

                    @canany(['view-quiz', 'view-question'])
                    <li
                        class="nav-item {{ Request::is('admin/quiz') || Request::is('admin/quiz/*') || Request::is('admin/question') || Request::is('admin/question/*') ? 'active' : '' }}">
                        <a data-toggle="collapse" href="#basequiz">
                            <i class="fas fa-question"></i>
                            <p>{{ __('admin_lang.manage') . ' ' . __('admin_lang.quiz') }}</p>
                            <span class="caret"></span>
                        </a>
                        <div class="collapse {{ Request::is('admin/quiz') || Request::is('admin/quiz/*') || Request::is('admin/question') || Request::is('admin/question/*') ? 'show' : '' }}"
                            id="basequiz">
                            <ul class="nav nav-collapse ">
                                @can('view-quiz')
                                <li>
                                    <a href="{{ routeUser('quiz.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.quiz') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('view-question')
                                <li>
                                    <a href="{{ routeUser('question.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.question') }}</span>
                                    </a>
                                </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                    @endcanany
                    @can('view-banner')
                    <li class="nav-item {{ Request::is('admin/banner') ? 'active' : '' }}">
                        <a href="{!! userUrl('banner') !!}" class="collapsed" aria-expanded="false">
                            <i class="fas fa-image"></i>
                            <p>{{ __('admin_lang.banner') }}</p>
                        </a>
                    </li>
                    @endcan
                    @can('view-mobile-screen')
                    <li class="nav-item {{ Request::is('admin/mobile-screens/*') ? 'active' : '' }}">
                        <a href="{!! userUrl('mobile-screens') !!}" class="collapsed" aria-expanded="false">
                            <i class="fas fa-mobile"></i>
                            <p>{{ __('admin_lang.mobile-screen') }}</p>
                        </a>
                    </li>
                    @endcan
                    @can('view-reel')
                    <li
                        class="nav-item {{ Request::is('admin/reel') || Request::is('admin/reel/*') ? 'active' : '' }}">
                        <a href="{!! userUrl('reel') !!}" class="collapsed" aria-expanded="false">
                            <i class="fas fa-video"></i>
                            <p>{{ __('admin_lang.reel') }}</p>
                        </a>
                    </li>
                    @endcan
                    @can('view-subscription-plan')
                    <li class="nav-item {{ Request::is('admin/plan') ? 'active' : '' }}">
                        <a href="{!! userUrl('plan') !!}" class="collapsed" aria-expanded="false">
                            <i class="fas fa-image"></i>
                            <p>{{ __('admin_lang.plan') }}</p>
                        </a>
                    </li>
                    @endcan
                    @can('view-reciter')
                    <li class="nav-item {{ Request::is('admin/reciter') ? 'active' : '' }}">
                        <a href="{!! userUrl('reciter') !!}" href="#reciter" class="collapsed" aria-expanded="false">
                            <i class="fas fa-user"></i>
                            <p>{{ __('admin_lang.reciters') }}</p>
                        </a>
                    </li>
                    @endcan
                    @can('view-notification')
                    <li class="nav-item {{ Request::is('admin/notification') ? 'active' : '' }}">
                        <a href="{!! userUrl('notification') !!}" class="collapsed" aria-expanded="false">
                            <i class="fas fa-globe"></i>
                            <p>{{ __('admin_lang.notification') }}</p>
                        </a>
                    </li>
                    @endcan
                    @can('view-video')
                    <li class="nav-item {{ Request::is('admin/video') ? 'active' : '' }}">
                        <a href="{!! userUrl('video') !!}" href="#video" class="collapsed" aria-expanded="false">
                            <i class="fas fa-video"></i>
                            <p>{{ __('admin_lang.videos') }}</p>
                        </a>
                    </li>
                    @endcan

                    {{-- <li class="nav-item {{ Request::is('admin/music_album') ? 'active' : '' }}">
                    <a href="{!! userUrl('music_album') !!}"   href="#music_album" class="collapsed" aria-expanded="false">
                        <i class="fas fa-music"></i>
                        <p>{{ __('admin_lang.music_album')}}</p>
                    </a>
                </li>
                <li class="nav-item {{ Request::is('admin/album_banner') ? 'active' : '' }}">
                    <a href="{!! userUrl('album_banner') !!}"   href="#album_banner" class="collapsed" aria-expanded="false">
                        <i class="fas fa-image"></i>
                        <p>{{ __('admin_lang.album_banner')}}</p>
                    </a>
                </li>
                
                <li class="nav-item {{ Request::is('admin/song') ? 'active' : '' }}">
                    <a href="{!! userUrl('song') !!}"   href="#singer" class="collapsed" aria-expanded="false">
                        <i class="fas fa-music"></i>
                        <p>{{ __('admin_lang.songs')}}</p>
                    </a>
                </li> --}}
                    @canany(['view-cms', 'view-faq'])
                    <li
                        class="nav-item {{ Request::is('admin/faq') || Request::is('admin/faq/*') || Request::is('admin/cms') || Request::is('admin/cms/*') ? 'active' : '' }}">
                        <a data-toggle="collapse" href="#base5">
                            <i class="fas fa-file"></i>
                            <p>{{ __('admin_lang.manage') . ' ' . __('admin_lang.pages') }}</p>
                            <span class="caret"></span>
                        </a>
                        <div class="collapse {{ Request::is('admin/faq') || Request::is('admin/faq/*') || Request::is('admin/cms') || Request::is('admin/cms/*') || Request::is('admin/contact') || Request::is('admin/contact/*') ? 'show' : '' }}"
                            id="base5">
                            <ul class="nav nav-collapse ">
                                @can('view-cms')
                                <li>
                                    <a href="{{ routeUser('cms.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.static_page') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('view-faq')
                                <li>
                                    <a href="{{ routeUser('faq.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.faq') }}</span>
                                    </a>
                                </li>
                                @endcan
                                <li>
                                    <a href="{{ routeUser('contact.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.contact') }}</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    @endcanany

                    @can('view-setting')
                    <li class="nav-item {{ Request::is('admin/setting') ? 'active' : '' }}">
                        <a href="{!! userUrl('setting') !!}" class="collapsed" aria-expanded="false">
                            <i class="fas fa-cog"></i>
                            <p>{{ __('admin_lang.setting') }}</p>
                        </a>
                    </li>
                    @endcan

                    @canany(['view-admin', 'view-role', 'view-permission'])
                    <li
                        class="nav-item {{ Request::is('admin/admin-user') || Request::is('admin/admin-user/*') || Request::is('admin/role') || Request::is('admin/role/*') || Request::is('admin/permission') || Request::is('admin/permission/*') ? 'active' : '' }}">
                        <a data-toggle="collapse" href="#adminmanagement">
                            <i class="fas fa-user-shield"></i>
                            <p>{{ __('admin_lang.admin_management') }}</p>
                            <span class="caret"></span>
                        </a>
                        <div class="collapse {{ Request::is('admin/admin-user') || Request::is('admin/admin-user/*') || Request::is('admin/role') || Request::is('admin/role/*') || Request::is('admin/permission') || Request::is('admin/permission/*') ? 'show' : '' }}"
                            id="adminmanagement">
                            <ul class="nav nav-collapse ">
                                @can('view-admin')
                                <li>
                                    <a href="{{ routeUser('admin-user.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.admins') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('view-role')
                                <li>
                                    <a href="{{ routeUser('role.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.roles') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('view-permission')
                                <li>
                                    <a href="{{ routeUser('permission.index') }}">
                                        <span class="sub-item">{{ __('admin_lang.permissions') }}</span>
                                    </a>
                                </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                    @endcanany
                {{-- End of menu items --}}
            </ul>
        </div>
    </div>
</div>
